<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

/** Self-registration, one-time password reset links and the account settings page. */
class AccountController extends Controller
{
    public function showRegister()
    {
        abort_unless(Setting::registrationEnabled(), 404);

        return view('auth.register');
    }

    public function register(Request $request)
    {
        abort_unless(Setting::registrationEnabled(), 404);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Only validated name, email and password are used; role and status are fixed here.
        $user = new User($data);
        $user->forceFill(['role' => User::ROLE_STUDENT, 'is_active' => false, 'pending_approval' => true])->save();

        return redirect()->route('login')->with('status', 'Registration received. An Admin must approve your account before you can log in.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset($data + ['password_confirmation' => $request->input('password_confirmation')], function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();
            $user->endSessions();
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'This link is invalid or has expired. Ask the Admin for a new one.']);
        }

        return redirect()->route('login')->with('status', 'Password saved. You can now log in.');
    }

    /** Account details, theme, password change and logout. */
    public function settings(Request $request)
    {
        return view('auth.account', ['user' => $request->user()]);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);
        Auth::logoutOtherDevices($data['current_password']);
        $request->user()->forceFill(['password' => $data['password']])->save();
        $request->session()->regenerate();

        return back()->with('status', 'Password changed.');
    }
}
