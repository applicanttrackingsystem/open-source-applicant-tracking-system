<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Support\FeatureFlags;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** The caller acts as the person who made the key, with that person's permissions. */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = ApiToken::findValid($request->bearerToken());

        if (! $token || ! $token->user?->is_active || ! FeatureFlags::enabled('open_api', $token->user->account)) {
            return response()->json(['message' => 'Missing or invalid API key.'], 401);
        }

        if (! $token->last_used_at?->gt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        Auth::setUser($token->user);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
