<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DomainMaintenance extends Model
{
    use HasFactory;

    protected $table = 'domain_maintenances';

    protected $fillable = [
        'domain',
        'is_enabled',
        'title',
        'message',
        'allowed_ips',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'allowed_ips' => 'array',
    ];

    /**
     * Kiểm tra xem domain có đang ở chế độ bảo trì không
     */
    public static function isMaintenanceMode($domain): bool
    {
        $maintenance = self::where('domain', $domain)
            ->where('is_enabled', true)
            ->first();
        
        return $maintenance !== null;
    }

    /**
     * Lấy thông tin bảo trì của domain
     */
    public static function getMaintenanceInfo($domain): ?self
    {
        return self::where('domain', $domain)
            ->where('is_enabled', true)
            ->first();
    }

    /**
     * Kiểm tra IP có được phép truy cập không
     */
    public function isIpAllowed($ip): bool
    {
        if (empty($this->allowed_ips)) {
            return false;
        }

        return in_array($ip, $this->allowed_ips);
    }
}
