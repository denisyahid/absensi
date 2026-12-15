<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya untuk user dengan jabatan "manajemen".
 * Dipakai pada halaman Daftar User dan SPPD.
 */
class ManajemenOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && $user->jabatan === 'manajemen', 403, 'Halaman ini hanya untuk manajemen.');

        return $next($request);
    }
}
