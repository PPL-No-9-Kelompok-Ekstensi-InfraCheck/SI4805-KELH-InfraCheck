<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Pastikan pengguna aktif yang sudah login memiliki salah satu peran yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->akun_aktif && $user->hasRole($roles),
            403,
            'Anda tidak memiliki hak akses untuk halaman ini.'
        );

        return $next($request);
    }
}
