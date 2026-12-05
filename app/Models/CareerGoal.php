<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CareerGoal extends Model
{
    protected $guarded = ['id', 'user_id'];

    public const STATUSES = ['exploring' => 'Exploring', 'working' => 'Working towards it', 'achieved' => 'Achieved'];

    public function career()
    {
        return $this->belongsTo(Career::class);
    }
}
