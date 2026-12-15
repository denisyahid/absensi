<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman dashboard absensi tidak dipakai manajemen.
 * User dengan jabatan "manajemen" langsung diarahkan ke Daftar User.
 */
class BukanManajemen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->jabatan === 'manajemen') {
            return redirect()->route('users');
        }

        return $next($request);
    }
}
