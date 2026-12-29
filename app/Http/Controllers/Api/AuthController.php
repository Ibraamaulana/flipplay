<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginAccountRequest;
use App\Http\Requests\RegisterAccountRequest;
use App\Models\ApiToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterAccountRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                ...$request->safe()->only(['name', 'email', 'password']),
                'role' => 'member',
            ]);

            $user->member()->create([
                'name' => $user->name,
                'member_code' => 'FP-'.Str::upper(Str::random(10)),
            ]);

            return $user->load('member');
        });

        return response()->json([
            'message' => 'Akun berhasil dibuat.',
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function login(LoginAccountRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi tidak cocok.'], 401);
        }

        return response()->json([
            'message' => 'Berhasil masuk.',
            'user' => $this->userPayload($user->load('member')),
            ...$this->issueToken($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['user' => $this->userPayload($user->load('member'))]);
    }

    public function logout(Request $request): JsonResponse
    {
        ApiToken::query()
            ->where('jti', $request->attributes->get('jwt_jti'))
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->delete();

        return response()->json(['message' => 'Sesi berhasil diakhiri.']);
    }

    /**
     * @return array{token: string, token_type: string, expires_at: string}
     */
    private function issueToken(User $user): array
    {
        $expiresAt = now()->addMinutes(config('jwt.lifetime_minutes'));
        $jti = (string) Str::uuid();

        ApiToken::create([
            'jti' => $jti,
            'user_id' => $user->id,
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => JWT::encode([
                'iss' => config('app.url'),
                'sub' => $user->id,
                'jti' => $jti,
                'iat' => now()->timestamp,
                'exp' => $expiresAt->timestamp,
            ], (string) config('jwt.secret'), 'HS256'),
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * @return array{id: int, name: string, email: string, role: string, member: array<string, mixed>|null}
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'member' => $user->member ? [
                'id' => $user->member->id,
                'name' => $user->member->name,
                'member_code' => $user->member->member_code,
            ] : null,
        ];
    }
}
