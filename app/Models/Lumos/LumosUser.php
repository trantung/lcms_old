<?php

namespace App\Models\Lumos;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LumosUser extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $table = 'lumos_users';
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
        'username',
        'password',
        'name',
        'avatar',
        'lumos_role_id'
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
            'password' => 'hashed',
        ];
    }

    /**
     * Get the histories for the user.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(LumosUserHistory::class, 'user_id');
    }

    /**
     * Get the readings for the user through pivot table.
     */
    public function readings(): BelongsToMany
    {
        return $this->belongsToMany(LumosReading::class, 'lumos_user_reading', 'user_id', 'lumos_reading_id');
    }

    /**
     * Get the user reading pivot records.
     */
    public function userReadings(): HasMany
    {
        return $this->hasMany(LumosUserReading::class, 'user_id');
    }
    
    /**
     * Get the classes where this user is a teacher.
     */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(LumosClass::class, 'lumos_class_teachers', 'teacher_id', 'lumos_class_id');
    }
    
    /**
     * Check if user is admin.
     */
    public function isAdmin(): bool
    {
        return $this->lumos_role_id == 1;
    }
    
    /**
     * Check if user is teacher.
     */
    public function isTeacher(): bool
    {
        return $this->lumos_role_id == 2;
    }
}


