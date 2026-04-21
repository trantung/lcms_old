<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckMenuPermission
{
    /**
     * Handle an incoming request.
     * 
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $menu  Menu identifier (e.g., 'video-ai', 'context', 'moodle-category', etc.)
     */
    public function handle(Request $request, Closure $next, string $menu): Response
    {
        $user = Auth::user();
        
        if (!$user) {
            return redirect('login');
        }

        // Define menu permissions
        // Structure: 'menu_name' => ['allowed_types' => [0,1,2], 'allowed_user_ids' => [1,2,3]]
        $menuPermissions = $this->getMenuPermissions();
        
        if (!isset($menuPermissions[$menu])) {
            // If menu not defined, allow access (for backward compatibility)
            return $next($request);
        }

        $permission = $menuPermissions[$menu];
        
        // Check if user type is allowed
        $allowedTypes = $permission['allowed_types'] ?? [];
        $allowedUserIds = $permission['allowed_user_ids'] ?? [];
        
        // Admin (type 1) has access to everything
        if ($user->type == 1) {
            return $next($request);
        }
        
        // Check if user type is in allowed types
        if (!empty($allowedTypes) && in_array($user->type, $allowedTypes)) {
            return $next($request);
        }
        
        // Check if user ID is in allowed user IDs
        if (!empty($allowedUserIds) && in_array($user->id, $allowedUserIds)) {
            return $next($request);
        }
        
        // No permission, redirect to dashboard
        return redirect('dashboard')->with('error', 'Bạn không có quyền truy cập trang này.');
    }

    /**
     * Get menu permissions configuration
     * Loads from config file for easier management
     */
    private function getMenuPermissions(): array
    {
        return config('menu_permissions', []);
    }
}

