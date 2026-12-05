<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DevelopmentActivity extends Model
{
    protected $guarded = ['id', 'user_id'];

    public const STATUSES = ['planned' => 'Planned', 'in_progress' => 'In progress', 'completed' => 'Completed'];

    public function skill()
    {
        return $this->belongsTo(Skill::class);
    }
}
