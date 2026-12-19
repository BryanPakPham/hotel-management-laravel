<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AmenityController extends Controller
{
    private const ICONS = [
        'bi bi-check2-circle' => 'Mặc định',
        'bi bi-wifi' => 'Wi-Fi',
        'bi bi-snow' => 'Điều hòa',
        'bi bi-tv' => 'Tivi',
        'bi bi-cup-straw' => 'Đồ uống',
        'bi bi-droplet' => 'Phòng tắm',
        'bi bi-door-open' => 'Cửa, ban công',
        'bi bi-safe' => 'Két sắt',
        'bi bi-wind' => 'Máy sấy, quạt',
        'bi bi-cup-hot' => 'Trà, cà phê',
    ];

    public function index()
    {
        $amenities = Amenity::with('roomTypes:id,name')->orderBy('id')->paginate(10);

        return view('admin.amenities.index', compact('amenities'));
    }

    public function create()
    {
        return view('admin.amenities.create', $this->formData(new Amenity()));
    }

    public function edit($id)
    {
        return view('admin.amenities.edit', $this->formData(Amenity::findOrFail($id)));
    }

    private function formData(Amenity $amenity): array
    {
        $icons = self::ICONS;
        if ($amenity->icon && !isset($icons[$amenity->icon])) {
            $icons[$amenity->icon] = 'Biểu tượng hiện tại';
        }

        return [
            'amenity' => $amenity,
            'icons' => $icons,
            'roomTypes' => RoomType::orderBy('name')->get(['id', 'name']),
            'selectedIds' => $amenity->exists ? $amenity->roomTypes->modelKeys() : [],
        ];
    }

    public function store(Request $request)
    {
        return $this->save($request, new Amenity());
    }

    public function update(Request $request, $id)
    {
        return $this->save($request, Amenity::findOrFail($id));
    }

    private function save(Request $request, Amenity $amenity)
    {
        $unique = Rule::unique('amenities', 'name');
        if ($amenity->exists) {
            $unique->ignore($amenity);
        }
        $allowedIcons = array_keys(self::ICONS);
        if ($amenity->icon) {
            $allowedIcons[] = $amenity->icon;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', $unique],
            'description' => ['nullable', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', Rule::in($allowedIcons)],
            'room_types' => ['sometimes', 'array'],
            'room_types.*' => ['integer', 'distinct', 'exists:room_types,id'],
        ], [
            'name.required' => 'Vui lòng nhập tên tiện nghi.',
            'name.max' => 'Tên tiện nghi tối đa 100 ký tự.',
            'name.unique' => 'Tên tiện nghi đã có trong danh mục.',
            'description.max' => 'Mô tả tối đa 255 ký tự.',
            'icon.in' => 'Vui lòng chọn biểu tượng có trong danh sách.',
            'room_types.*.exists' => 'Loại phòng không còn tồn tại. Vui lòng tải lại trang.',
        ]);

        DB::transaction(function () use ($amenity, $request, $data) {
            $ids = $data['room_types'] ?? [];
            unset($data['room_types']);
            $amenity->fill($data)->save();
            if ($request->boolean('links_present') || $request->has('room_types')) {
                $amenity->roomTypes()->withTimestamps()->sync($ids);
            }
        }, 3);

        return redirect()->route('admin.amenities.index')
            ->with('success', $amenity->wasRecentlyCreated
                ? 'Thêm tiện nghi thành công.' : 'Cập nhật tiện nghi thành công.');
    }

    public function destroy($id)
    {
        $deleted = DB::transaction(function () use ($id) {
            $amenity = Amenity::lockForUpdate()->findOrFail($id);
            if ($amenity->roomTypes()->exists()) {
                return false;
            }

            return $amenity->delete();
        });

        if (!$deleted) {
            return back()->withErrors([
                'amenity' => 'Tiện nghi đang được sử dụng. Hãy bỏ chọn các loại phòng áp dụng và lưu trước khi xóa.',
            ]);
        }

        return redirect()->route('admin.amenities.index')->with('success', 'Xóa tiện nghi thành công.');
    }
}
