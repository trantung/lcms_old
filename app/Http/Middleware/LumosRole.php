<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LumosRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Roles that are allowed (1 = admin, 2 = teacher)
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!Auth::guard('lumos')->check()) {
            return redirect()->route('lumos.login');
        }

        $user = Auth::guard('lumos')->user();
        $userRole = $user->lumos_role_id;

        // Check if user role is in allowed roles
        if (!in_array($userRole, $roles)) {
            abort(403, 'Unauthorized access');
        }

        return $next($request);
    }
}

