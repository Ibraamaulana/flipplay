<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCreator
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isCreator()) {
            if (! $request->expectsJson()) {
                abort(403, 'Halaman ini hanya tersedia untuk creator.');
            }

            return new JsonResponse(['message' => 'Akses ini khusus creator.'], 403);
        }

        return $next($request);
    }
}
