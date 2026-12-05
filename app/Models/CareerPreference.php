<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CareerPreference extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $casts = ['interests' => 'array', 'work_areas' => 'array'];
}
