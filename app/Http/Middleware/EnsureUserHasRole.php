<?php

namespace App\Http\Middleware;

use App\Models\User;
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
            $roleLabels = array_map(
                static fn (string $role): string => User::ROLES[$role] ?? ucfirst($role),
                $roles
            );
            $allowedText = count($roleLabels) > 1
                ? implode(', ', array_slice($roleLabels, 0, -1)).' atau '.end($roleLabels)
                : $roleLabels[0];

            abort(403, "Akses ditolak. Halaman ini hanya dapat diakses oleh akun dengan peran {$allowedText}.");
        }

        return $next($request);
    }
}
