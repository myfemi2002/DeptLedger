<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Authentication token is required.'], 401);
        }

        $user = User::withoutGlobalScopes()->with(['role', 'tenant'])->get()
            ->first(fn (User $candidate) => $candidate->api_token && Hash::check($token, $candidate->api_token));

        if (! $user || ! $user->is_active) {
            return response()->json(['message' => 'Invalid or inactive authentication token.'], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn (): User => $user);

        return $next($request);
    }
}
