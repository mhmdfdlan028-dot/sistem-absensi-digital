<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Hanya wali kelas yang boleh memvalidasi absensi kelasnya. */
class EnsureWaliKelas
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Auth::user()?->isWaliKelas(), 403, 'Halaman ini hanya untuk wali kelas.');

        return $next($request);
    }
}
