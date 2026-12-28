<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks suspended students from every protected API route, even if they
 * still hold a token from before the suspension.
 */
class EnsureStudentNotSuspended
{
    public const MESSAGE = 'Your account is suspended. Please contact the university.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->suspended_at !== null) {
            // Revoke the Bearer token used (session-based auth has a TransientToken: nothing to revoke)
            $token = $user->currentAccessToken();

            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            return response()->json([
                'status' => 'error',
                'code' => 403,
                'error' => self::MESSAGE,
                'suspended' => true,
            ], 403);
        }

        return $next($request);
    }
}
