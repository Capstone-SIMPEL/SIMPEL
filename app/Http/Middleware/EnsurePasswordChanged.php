<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Pastikan pengguna yang dibuat oleh Super Admin (must_change_password = true)
     * tidak dapat mengakses halaman apa pun sebelum menyelesaikan penggantian kata sandi wajib.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->mustChangePassword()) {
            return $next($request);
        }

        if ($request->routeIs('password.force-change', 'password.force-change.update', 'logout')) {
            return $next($request);
        }

        return redirect()
            ->route('password.force-change')
            ->with('info', 'Anda wajib mengganti kata sandi awal terlebih dahulu sebelum mengakses SIMPEL.');
    }
}
