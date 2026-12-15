<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUser
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->role === 'user', 403, 'Halaman hanya tersedia untuk pengguna.');

        return $next($request);
    }
}
