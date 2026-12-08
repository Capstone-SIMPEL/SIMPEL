<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Pastikan pengguna terautentikasi, berstatus aktif, dan memiliki peran yang diizinkan.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Akun Anda telah dinonaktifkan dan tidak dapat mengakses sistem.',
                ]);
        }

        if (! empty($roles) && ! $user->hasRole(...$roles)) {
            abort(403, 'Akses ditolak. Halaman ini hanya dapat diakses oleh akun dengan peran Super Admin.');
        }

        return $next($request);
    }
}
