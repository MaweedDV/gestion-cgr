<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarUsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->activo,403,'La cuenta no está habilitada.');
        return $next($request);
    }
}
