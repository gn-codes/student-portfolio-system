<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentSkill extends Model
{
    protected $guarded = ['id', 'user_id'];

    public function skill()
    {
        return $this->belongsTo(Skill::class);
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_student_skill');
    }
}
