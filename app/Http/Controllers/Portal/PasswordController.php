<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\EmployeeAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        /** @var EmployeeAccount $account */
        $account = Auth::guard('employee')->user();

        return view('portal.password', ['forced' => (bool) $account->must_change_password]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var EmployeeAccount $account */
        $account = Auth::guard('employee')->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'برجاء إدخال كلمة المرور الحالية.',
            'password.required' => 'برجاء إدخال كلمة المرور الجديدة.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
            'password.confirmed' => 'كلمتا المرور غير متطابقتين.',
        ]);

        if (! Hash::check($data['current_password'], $account->password)) {
            return back()->withErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }

        if (Str::lower($data['password']) === Str::lower((string) $account->username)) {
            return back()->withErrors(['password' => 'كلمة المرور لا يمكن أن تكون نفس اسم الدخول.']);
        }

        $account->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();

        return redirect()
            ->route('portal.home')
            ->with('status', 'تم تغيير كلمة المرور بنجاح.');
    }
}
