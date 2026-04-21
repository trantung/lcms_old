<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Carbon\Carbon;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'moodle_user_id',
        'password',
        'type',
        'avatar_url'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

<<<<<<< HEAD
    // Mối quan hệ: Một người dùng có nhiều vai trò
    public function roles()
    {
        return $this->belongsToMany(Roles::class, 'user_role', 'user_id', 'role_id');
    }

    public function teacher()
    {
        return $this->hasOne(Teachers::class, 'user_id');
=======
    public function chatLimit()
    {
        return $this->hasOne(ChatLimit::class);
    }

    /**
     * Get or create chat limit record for user
     */
    public function getChatLimitRecord()
    {
        $chatLimit = $this->chatLimit;
        
        if (!$chatLimit) {
            $chatLimit = ChatLimit::create([
                'user_id' => $this->id,
                'daily_count' => 0,
                'last_reset_date' => Carbon::today(),
            ]);
        }
        
        return $chatLimit;
    }

    /**
     * Check if user has reached daily message limit
     */
    public function hasReachedMessageLimit($maxDailyMessages = 20)
    {
        return $this->getChatLimitRecord()->hasReachedLimit($maxDailyMessages);
    }

    /**
     * Increment user's daily message count
     */
    public function incrementMessageCount()
    {
        return $this->getChatLimitRecord()->incrementCount();
    }

    /**
     * Get remaining messages for the day
     */
    public function remainingMessages($maxDailyMessages = 20)
    {
        return $this->getChatLimitRecord()->remainingMessages($maxDailyMessages);
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->type == 1;
    }

    /**
     * Check if user is manager
     */
    public function isManager(): bool
    {
        return $this->type == 2;
    }

    /**
     * Check if user can access a specific menu
     * 
     * @param string $menu Menu identifier
     * @return bool
     */
    public function canAccessMenu(string $menu): bool
    {
        // Admin has access to everything
        if ($this->isAdmin()) {
            return true;
        }

        // Load menu permissions from config
        $menuPermissions = config('menu_permissions', []);

        if (!isset($menuPermissions[$menu])) {
            // If menu not defined, allow access (for backward compatibility)
            return true;
        }

        $permission = $menuPermissions[$menu];
        $allowedTypes = $permission['allowed_types'] ?? [];
        $allowedUserIds = $permission['allowed_user_ids'] ?? [];

        // Check if user type is in allowed types
        if (!empty($allowedTypes) && in_array($this->type, $allowedTypes)) {
            return true;
        }

        // Check if user ID is in allowed user IDs
        if (!empty($allowedUserIds) && in_array($this->id, $allowedUserIds)) {
            return true;
        }

        return false;
>>>>>>> production
    }
}