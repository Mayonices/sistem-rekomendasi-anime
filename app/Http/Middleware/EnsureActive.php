<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class EnsureActive { public function handle(Request $request, Closure $next): Response {
    if ($request->user() && !$request->user()->is_active) {
        auth()->logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        abort(403, 'Akun dinonaktifkan.');
    }
    return $next($request);
}}
