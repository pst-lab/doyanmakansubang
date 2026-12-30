<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'Akun staf Anda sedang dinonaktifkan oleh Admin.',
            ]);
        }

        if ($roles !== [] && ! $user->hasRole(...$roles)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk peran Anda.'], 403);
            }

            return response()->view('errors.403', ['user' => $user], 403);
        }

        return $next($request);
    }
}
