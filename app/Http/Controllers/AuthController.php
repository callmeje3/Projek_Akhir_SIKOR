<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! $user->is_active || ! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->recordActivity($request, 'login_failed', 'auth', 'Percobaan login gagal.');

            return redirect()->route('login')->withErrors([
                'email' => 'Email atau password salah, atau akun sedang nonaktif.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $this->recordActivity($request, 'login', 'auth', 'Pengguna berhasil login.');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->recordActivity($request, 'logout', 'auth', 'Pengguna berhasil logout.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
