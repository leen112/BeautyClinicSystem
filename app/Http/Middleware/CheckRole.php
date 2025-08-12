<?php


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use Illuminate\Support\Facades\Log;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        Log::info('Checking role. User ID: ' . ($user ? $user->id : 'GUEST') . ', User role is: "' . ($user ? $user->role : 'GUEST') . '". Required roles are: ' . implode(', ', $roles));

        if (! $user) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        if (! in_array($user->role, $roles)) {
            return response()->json(['message' => 'Forbidden. You do not have the required role.'], 403);
        }

        return $next($request);
    }
}
