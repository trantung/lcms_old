<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\DomainMaintenance;
use Symfony\Component\HttpFoundation\Response;

class CheckDomainMaintenance
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Bỏ qua các routes admin và authentication để có thể quản lý maintenance
        $path = $request->path();
        if (str_starts_with($path, 'admin') || 
            str_starts_with($path, 'login') || 
            str_starts_with($path, 'logout') ||
            str_starts_with($path, 'register') ||
            str_starts_with($path, 'password') ||
            str_starts_with($path, 'email') ||
            str_starts_with($path, 'verify') ||
            str_starts_with($path, 'confirm') ||
            str_starts_with($path, 'dashboard') ||
            str_starts_with($path, 'profile') ||
            $path === '' ||
            $path === '/') {
            return $next($request);
        }
        
        // Lấy domain từ request
        $host = $request->getHost();
        
        // Kiểm tra xem domain có đang ở chế độ bảo trì không
        $maintenance = DomainMaintenance::getMaintenanceInfo($host);
        
        if ($maintenance) {
            // Kiểm tra IP có được phép truy cập không
            $clientIp = $request->ip();
            
            // Nếu có danh sách IP được phép và IP hiện tại nằm trong danh sách -> cho phép truy cập
            if (!empty($maintenance->allowed_ips) && $maintenance->isIpAllowed($clientIp)) {
                return $next($request);
            }
            
            // Hiển thị màn hình bảo trì cho các trường hợp còn lại
            return response()->view('maintenance', [
                'maintenance' => $maintenance
            ], 503);
        }
        
        return $next($request);
    }
}