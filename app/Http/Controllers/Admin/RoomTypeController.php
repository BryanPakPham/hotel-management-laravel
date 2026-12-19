<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Services\RoomGallery;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoomTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = RoomType::with(['images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order')]);

        if ($request->filled('keyword')) {
            $query->where('name', 'like', '%' . $request->keyword . '%');
        }

        $roomTypes = $query
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.room-types.index', compact('roomTypes'));
    }

    public function create()
    {
        return view('admin.room-types.create', [
            'amenities' => Amenity::orderBy('name')->get(['id', 'name']),
            'selectedIds' => [],
        ]);
    }

    public function edit(string $id)
    {
        $roomType = RoomType::with(['images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order')])->findOrFail($id);

        return view('admin.room-types.edit', [
            'roomType' => $roomType,
            'amenities' => Amenity::orderBy('name')->get(['id', 'name']),
            'selectedIds' => $roomType->amenities->modelKeys(),
        ]);
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, string $id)
    {
        return $this->save($request, $id);
    }

    private function save(Request $request, ?string $id = null)
    {
        $validated = $request->validate([
            'is_active' => ['sometimes','boolean'],
            'images' => ['sometimes','array','max:12'],
            'images.*' => ['required','image','mimes:jpg,jpeg,png,webp','max:4096','dimensions:max_width=8000,max_height=8000'],
            'cover' => ['nullable','string','regex:/^(old|new)-[0-9]+$/'],
            'image_order' => ['sometimes','array'],
            'image_order.*' => ['integer','min:1','max:999'],
            'remove_images' => ['sometimes','array'],
            'remove_images.*' => ['integer','distinct'],
            'amenities' => ['sometimes', 'array'],
            'amenities.*' => ['integer', 'distinct', 'exists:amenities,id'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'max_adults' => ['required', 'integer', 'min:1', 'max:255'],
            'max_children' => ['required', 'integer', 'min:0', 'max:255'],
            'bed_type' => ['required', 'string', 'max:100'],
            'area' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
        ], [
            'images.*.image' => 'Tệp tải lên phải là hình ảnh.',
            'images.*.max' => 'Mỗi ảnh tối đa 4 MB.',
            'images.*.mimes' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
            'amenities.*.exists' => 'Tiện nghi không còn tồn tại. Vui lòng tải lại trang.',
            'name.required' => 'Vui lòng nhập tên loại phòng.',
            'base_price.required' => 'Vui lòng nhập giá cơ bản.',
            'base_price.numeric' => 'Giá phòng phải là số.',
            'base_price.min' => 'Giá phòng không được âm.',
            'max_adults.required' => 'Vui lòng nhập số người lớn tối đa.',
            'max_adults.min' => 'Số người lớn tối thiểu là 1.',
            'max_children.required' => 'Vui lòng nhập số trẻ em tối đa.',
            'bed_type.required' => 'Vui lòng nhập loại giường.',
            'area.required' => 'Vui lòng nhập diện tích phòng.',
            'area.gt' => 'Diện tích phải lớn hơn 0.',
        ]);

        $gallery = app(RoomGallery::class);
        $paths = [];
        try {
            foreach (array_values($request->file('images', [])) as $file) {
                $path = $file->store('room-images/uploads', 'public');
                if (!$path) {
                    throw ValidationException::withMessages(['images' => 'Không thể lưu ảnh. Hãy kiểm tra quyền ghi storage.']);
                }
                $paths[] = $path;
            }
            $removed = DB::transaction(function () use ($id, $request, $validated, $paths, $gallery) {
                $type = $id === null ? new RoomType() : RoomType::lockForUpdate()->findOrFail($id);
                $type->fill(Arr::only($validated, $type->getFillable()));
                if ($id && ($type->isDirty('max_adults') || $type->isDirty('max_children'))) {
                    $conflict = DB::table('booking_rooms as br')->join('bookings as b', 'b.id', '=', 'br.booking_id')
                        ->where('br.room_type_id', $id)
                        ->whereIn('b.status', ['pending','confirmed','checked_in'])
                        ->where(fn ($q) => $q->where('b.check_out_date', '>', today()->toDateString())->orWhere('b.status','checked_in'))
                        ->where(fn ($q) => $q->where('b.num_adults', '>', $type->max_adults)
                            ->orWhere('b.num_children', '>', $type->max_children))->value('b.booking_code');
                    if ($conflict) {
                        throw ValidationException::withMessages(['max_adults' => "Sức chứa mới không đủ cho đơn $conflict."]);
                    }
                }
                if (!$id || $type->isDirty('name')) {
                    $type->slug = $this->generateUniqueSlug($type->name, $id ? (int) $id : null);
                }
                $type->save();
                if ($request->boolean('links_present') || $request->has('amenities')) {
                    $type->amenities()->withTimestamps()->sync($validated['amenities'] ?? []);
                }
                return $gallery->sync($type, $validated, $paths);
            }, 3);
        } catch (\Throwable $e) {
            $gallery->cleanup($paths);
            throw $e;
        }
        $gallery->cleanup($removed);
        return redirect()->route('admin.room-types.index')->with('success', 'Đã lưu loại phòng và bộ ảnh dùng chung.');
    }

    public function destroy(string $id)
    {
        $paths = DB::transaction(function () use ($id) {
            $type = RoomType::lockForUpdate()->findOrFail($id);
            if ($type->rooms()->exists() || DB::table('booking_rooms')->where('room_type_id', $id)->exists()) {
                return null;
            }
            $paths = $type->images()->pluck('path')->all();
            $type->delete();
            return $paths;
        });
        if ($paths === null) {
            return back()->with('error', 'Loại phòng có phòng hoặc lịch sử đặt. Hãy ngừng nhận đặt mới.');
        }
        app(RoomGallery::class)->cleanup($paths);
        return redirect()->route('admin.room-types.index')->with('success', 'Đã xóa loại phòng.');
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'loai-phong';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (
            DB::table('room_types')
                ->where('slug', $slug)
                ->when($ignoreId, function ($query) use ($ignoreId) {
                    $query->where('id', '<>', $ignoreId);
                })
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
