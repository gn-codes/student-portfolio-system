<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resume extends Model
{
    protected $guarded = ['id', 'user_id'];

    public const TEMPLATES = ['classic' => 'Classic', 'modern' => 'Modern', 'compact' => 'Compact'];

    public const SECTIONS = ['education', 'experience', 'skills', 'projects', 'achievements'];

    protected function casts(): array
    {
        return ['show_email' => 'boolean', 'selection' => 'array'];
    }

    /** Web links typed by the student, one per line. */
    public function linkList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->links))));
    }
}
