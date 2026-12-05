<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $guarded = ['id', 'user_id'];

    public function skills()
    {
        return $this->belongsToMany(StudentSkill::class, 'project_student_skill');
    }
}
