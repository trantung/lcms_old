<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SsoSession extends Model
{
    use HasFactory;

    protected $table = 'sso_sessions';

    protected $fillable = [
        'session_id',
        'user_id',
        'token',
        'user_info',
        'expired_at'
    ];

    protected $casts = [
        'user_info' => 'array',
        'expired_at' => 'datetime'
    ];

    /**
     * Check if session is expired
     */
    public function isExpired(): bool
    {
        if (!$this->expired_at) {
            return false;
        }
        
        return now()->greaterThan($this->expired_at);
    }

    /**
     * Check if session is valid (not expired)
     */
    public function isValid(): bool
    {
        return !$this->isExpired();
    }

    /**
     * Create or update session
     */
    public static function createOrUpdate($sessionId, $token, $userInfo = null, $expiredAt = null, $userId = null)
    {
        return self::updateOrCreate(
            ['session_id' => $sessionId],
            [
                'user_id' => $userId,
                'token' => $token,
                'user_info' => $userInfo,
                'expired_at' => $expiredAt,
                'updated_at' => now()
            ]
        );
    }

    /**
     * Find valid session by session_id
     */
    public static function findValid($sessionId)
    {
        $session = self::where('session_id', $sessionId)->first();
        
        if (!$session || $session->isExpired()) {
            return null;
        }
        
        return $session;
    }

    /**
     * Clean up expired sessions (can be called by scheduler)
     */
    public static function cleanupExpired()
    {
        return self::where('expired_at', '<', now())->delete();
    }
}