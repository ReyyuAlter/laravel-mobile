<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;

class AuthApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token || !User::where('api_token', $token)->first()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // set user di request
        $request->setUserResolver(function () use ($token) {
            return User::where('api_token', $token)->first();
        });

        return $next($request);
    }
}
