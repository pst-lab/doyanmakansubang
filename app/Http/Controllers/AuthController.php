<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginValue = trim($credentials['login']);
        $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($field, $loginValue)->first();
        if ($user && ! $user->is_active) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun staf ini sedang dinonaktifkan. Hubungi Admin.']);
        }

        if (! Auth::attempt([$field => $loginValue, 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Username/email atau password salah.']);
        }

        $request->session()->regenerate();

        return $this->redirectByRole(Auth::user(), useIntended: true);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari Portal Staf.');
    }

    private function redirectByRole(User $user, bool $useIntended = false): RedirectResponse
    {
        $defaultRoute = $user->isAdmin() ? route('admin.dashboard') : route('kasir.pos');

        if ($useIntended) {
            $intended = session()->pull('url.intended');
            if ($intended && ($user->isAdmin() || ! str_contains($intended, '/admin'))) {
                return redirect()->to($intended);
            }
        }

        return redirect()->to($defaultRoute);
    }
}
