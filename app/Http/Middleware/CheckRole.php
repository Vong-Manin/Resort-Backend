<?php

/**
 * CheckRole.php
 * --------------------------------------------------------------------------
 * Route-level Role-Based Access Control (RBAC) middleware.
 * Rejects unauthenticated, disabled, or unauthorized users BEFORE the
 * request ever reaches a Controller.
 *
 * Usage in routes:
 *   Route::middleware(['auth:sanctum', 'role:admin,owner'])->group(...)
 *   Route::middleware(['auth:sanctum', 'role:owner'])->group(...)
 * --------------------------------------------------------------------------
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  string  ...$roles  Allowed roles for this route group
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // 1. Ensure the user is authenticated
        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // 2. Ensure the account is still active
        if (isset($user->is_active) && ! $user->is_active) {
            return response()->json([
                'message' => 'Account is disabled.',
            ], 403);
        }

        // 3. Ensure the user's role matches at least one allowed role
        if (! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Forbidden. You do not have permission to access this resource.',
            ], 403);
        }

        return $next($request);
    }
}
