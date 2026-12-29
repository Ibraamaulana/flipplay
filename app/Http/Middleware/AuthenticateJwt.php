<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Models\User;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use UnexpectedValueException;

class AuthenticateJwt
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return new JsonResponse(['message' => 'Bearer token diperlukan.'], 401);
        }

        try {
            $claims = JWT::decode($token, new Key((string) config('jwt.secret'), 'HS256'));
        } catch (UnexpectedValueException) {
            return new JsonResponse(['message' => 'Token tidak valid atau sudah kedaluwarsa.'], 401);
        }

        if (
            ! isset($claims->iss, $claims->sub, $claims->jti)
            || $claims->iss !== config('app.url')
            || ! is_numeric($claims->sub)
            || ! is_string($claims->jti)
        ) {
            return new JsonResponse(['message' => 'Klaim token tidak sesuai.'], 401);
        }

        $storedToken = ApiToken::query()
            ->where('jti', $claims->jti)
            ->where('user_id', $claims->sub)
            ->where('expires_at', '>', now())
            ->first();

        if (! $storedToken) {
            return new JsonResponse(['message' => 'Sesi tidak ditemukan atau sudah berakhir.'], 401);
        }

        $user = User::query()->find($storedToken->user_id);

        if (! $user) {
            return new JsonResponse(['message' => 'Akun untuk sesi ini tidak ditemukan.'], 401);
        }

        $request->setUserResolver(fn (): User => $user);
        $request->attributes->set('jwt_jti', $storedToken->jti);

        return $next($request);
    }
}
