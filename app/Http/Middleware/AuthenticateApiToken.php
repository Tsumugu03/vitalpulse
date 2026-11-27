<?php

namespace App\Http\Middleware;

use App\Services\ApiTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function __construct(private ApiTokenService $tokens)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();

        // Dua pesan berbeda agar penyebab 401 bisa dibedakan.
        if ($token === '') {
            return response()->json(['message' => 'Header Authorization tidak diterima server.'], 401);
        }

        $user = $this->tokens->findUser($token);

        if (! $user) {
            return response()->json(['message' => 'Token tidak dikenali. Scan ulang QR dari web.'], 401);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
