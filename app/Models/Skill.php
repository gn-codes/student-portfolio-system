<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    protected $fillable = ['name', 'category'];

    public const LEVELS = [1 => 'Beginner', 2 => 'Basic', 3 => 'Intermediate', 4 => 'Advanced'];
}
