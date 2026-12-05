<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Achievement extends Model
{
    protected $guarded = ['id', 'user_id'];

    public const TYPES = ['achievement' => 'Achievement', 'certificate' => 'Certificate', 'award' => 'Award', 'extracurricular' => 'Extracurricular activity'];
}
