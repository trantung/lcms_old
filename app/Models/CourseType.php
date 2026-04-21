<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseType extends Model
{
    use HasFactory;

    protected $table = 'course_types';

    protected $fillable = [
        'name',
        'code',
        'description',
        'sort_order',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer'
    ];

    /**
     * Scope để lấy các loại khóa học đang hoạt động
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope để sắp xếp theo thứ tự
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('name', 'asc');
    }

    /**
     * Lấy danh sách loại khóa học cho dropdown
     */
    public static function getForSelect()
    {
        return self::active()
            ->ordered()
            ->pluck('name', 'id')
            ->toArray();
    }

    /**
     * Lấy danh sách loại khóa học với mã
     */
    public static function getForSelectWithCode()
    {
        return self::active()
            ->ordered()
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->id => $item->name . ' (' . $item->code . ')'];
            })
            ->toArray();
    }
}