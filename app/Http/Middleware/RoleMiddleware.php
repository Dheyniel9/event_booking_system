<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!$this->userHasRequiredRole($request, $roles)) {
            return $this->unauthorizedResponse();
        }

        return $next($request);
    }

    private function userHasRequiredRole(Request $request, array $roles): bool
    {
        $user = $request->user();

        if (!$user) {
            return false;
        }

        return in_array($user->role, $roles);
    }

    private function unauthorizedResponse(): Response
    {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized. You do not have permission to access this resource.',
            'data' => null,
            'errors' => null,
        ], 403);
    }
}
