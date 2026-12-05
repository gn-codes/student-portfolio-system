<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\CrudController;
use App\Models\DevelopmentActivity;
use App\Models\Skill;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Model;

class ActivityController extends CrudController
{
    protected string $title = 'Skill Development Activities';

    protected string $route = 'student.activities';

    protected function query()
    {
        return auth()->user()->activities();
    }

    protected function columns(): array
    {
        return [
            'Activity' => fn ($r) => $r->title,
            'Skill' => fn ($r) => $r->skill?->name,
            'Status' => fn ($r) => DevelopmentActivity::STATUSES[$r->status],
            'Due' => fn ($r) => $r->due_date,
        ];
    }

    protected function fields(?Model $item): array
    {
        return [
            'title' => ['label' => 'Activity', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'skill_id' => ['label' => 'Skill (optional)', 'type' => 'select', 'options' => Skill::orderBy('name')->pluck('name', 'id')->all(), 'rules' => 'nullable|exists:skills,id'],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => DevelopmentActivity::STATUSES, 'rules' => ['required', Rule::in(array_keys(DevelopmentActivity::STATUSES))]],
            'due_date' => ['label' => 'Due date', 'type' => 'date', 'rules' => 'nullable|date'],
            'notes' => ['label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
        ];
    }
}
