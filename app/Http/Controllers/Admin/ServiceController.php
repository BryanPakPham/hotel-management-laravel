<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    public function index()
    {
        $services = DB::table('services')->orderBy('id')->paginate(10);

        return view('admin.services.index', compact('services'));
    }

    public function create()
    {
        return view('admin.services.create');
    }

    public function store(Request $request)
    {
        $data = $this->validateService($request);
        $data['created_at'] = now();
        $data['updated_at'] = now();

        DB::table('services')->insert($data);

        return redirect()->route('admin.services.index')
            ->with('success', 'Thêm dịch vụ thành công.');
    }

    public function edit($id)
    {
        $service = DB::table('services')->where('id', $id)->first();
        abort_if(!$service, 404);

        return view('admin.services.edit', compact('service'));
    }

    public function update(Request $request, $id)
    {
        $service = DB::table('services')->where('id', $id)->first();
        abort_if(!$service, 404);

        $data = $this->validateService($request);
        $data['updated_at'] = now();

        DB::table('services')->where('id', $id)->update($data);

        return redirect()->route('admin.services.index')
            ->with('success', 'Cập nhật dịch vụ thành công.');
    }

    public function destroy($id)
    {
        $service = DB::table('services')->where('id', $id)->first();
        abort_if(!$service, 404);

        $message = 'Dịch vụ đã được khách sử dụng. Vui lòng chuyển sang ngừng hoạt động thay vì xóa.';

        if (DB::table('booking_services')->where('service_id', $id)->exists()) {
            return redirect()->route('admin.services.index')->with('error', $message);
        }

        try {
            DB::table('services')->where('id', $id)->delete();
        } catch (QueryException $e) {
            // Khóa ngoại vẫn bảo vệ dữ liệu nếu có lượt sử dụng mới trước khi xóa.
            if (in_array((string) $e->getCode(), ['23000', '23503'], true)) {
                return redirect()->route('admin.services.index')->with('error', $message);
            }
            throw $e;
        }

        return redirect()->route('admin.services.index')
            ->with('success', 'Xóa dịch vụ thành công.');
    }

    private function validateService(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'price' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'unit' => 'required|string|max:30',
            'description' => 'nullable|string|max:255',
            'is_active' => 'required|in:0,1',
        ], [
            'name.required' => 'Vui lòng nhập tên dịch vụ.',
            'name.max' => 'Tên dịch vụ không được vượt quá 100 ký tự.',
            'price.required' => 'Vui lòng nhập giá dịch vụ.',
            'price.numeric' => 'Giá dịch vụ phải là số.',
            'price.min' => 'Giá dịch vụ không được nhỏ hơn 0.',
            'price.max' => 'Giá dịch vụ vượt quá giới hạn cho phép.',
            'price.decimal' => 'Giá chỉ được có tối đa 2 chữ số thập phân.',
            'unit.required' => 'Vui lòng nhập đơn vị tính.',
            'unit.max' => 'Đơn vị tính không được vượt quá 30 ký tự.',
            'description.max' => 'Mô tả không được vượt quá 255 ký tự.',
            'is_active.required' => 'Vui lòng chọn trạng thái dịch vụ.',
            'is_active.in' => 'Trạng thái dịch vụ không hợp lệ.',
        ]);
    }
}
