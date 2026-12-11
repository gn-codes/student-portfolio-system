<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Career extends Model
{
    protected $fillable = ['title', 'description', 'learning_tips', 'work_area_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function skills()
    {
        return $this->belongsToMany(Skill::class)->withPivot('required_level', 'is_required');
    }

    public function interests()
    {
        return $this->belongsToMany(Category::class, 'career_category');
    }

    /** Courses this career fits. Empty means it applies to every course. Not used by career matching. */
    public function courses()
    {
        return $this->belongsToMany(Category::class, 'career_course')->where('categories.type', 'course');
    }

    public function workArea()
    {
        return $this->belongsTo(Category::class, 'work_area_id');
    }
}
