<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->validate(['q' => 'nullable|string|max:120'])['q'] ?? '';
        $staff = User::where('role', 'receptionist')
            ->when($q !== '', fn ($query) => $query->where(fn ($filter) =>
                $filter->where('name','like',"%$q%")->orWhere('email','like',"%$q%")))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('admin.staff.index', compact('staff', 'q'));
    }

    public function create()
    {
        return view('admin.staff.form', ['employee'=>new User()]);
    }

    public function edit($id)
    {
        return view('admin.staff.form', ['employee'=>User::where('role','receptionist')->findOrFail($id)]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new User());
    }

    public function update(Request $request, $id)
    {
        return $this->save($request, User::where('role','receptionist')->findOrFail($id));
    }

    private function save(Request $request, User $employee)
    {
        $data = $request->validate([
            'name'=>'required|string|max:255',
            'email'=>['required','email','max:255',Rule::unique('users','email')->ignore($employee)],
            'phone'=>'nullable|string|max:20',
            'address'=>'nullable|string|max:255',
            'password'=>[$employee->exists ? 'nullable' : 'required','string','min:8','max:72','confirmed'],
            'is_active'=>'required|boolean',
        ], [
            'email.unique'=>'Email đã có tài khoản.',
            'password.confirmed'=>'Mật khẩu xác nhận chưa trùng khớp.',
            'password.min'=>'Mật khẩu phải có ít nhất 8 ký tự.',
        ]);
        if (!$request->filled('password')) {
            unset($data['password']);
        }
        $employee->fill($data);
        $employee->role = 'receptionist';
        $employee->save();

        return redirect()->route('admin.staff.index')->with('success','Đã lưu tài khoản lễ tân.');
    }
}
