<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\CrudController;
use App\Models\Skill;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Model;

class SkillController extends CrudController
{
    protected string $title = 'My Skills';

    protected string $route = 'student.skills';

    protected function query()
    {
        return auth()->user()->studentSkills();
    }

    protected function columns(): array
    {
        return [
            'Skill' => fn ($r) => $r->skill->name,
            'Level' => fn ($r) => $r->proficiency.' - '.Skill::LEVELS[$r->proficiency],
            'Evidence' => fn ($r) => $r->evidence,
            'Shown in projects' => fn ($r) => $r->projects->pluck('title')->implode(', '),
            'Public' => fn ($r) => $r->is_public ? 'Yes' : 'No',
        ];
    }

    protected function fields(?Model $item): array
    {
        return [
            'skill_id' => ['label' => 'Skill', 'type' => 'select', 'options' => Skill::orderBy('name')->pluck('name', 'id')->all(),
                'rules' => ['required', 'exists:skills,id', Rule::unique('student_skills')->where('user_id', auth()->id())->ignore($item?->id)],
                'help' => 'Ask the Admin if a skill is missing. To use a project as evidence, edit the project and tick this skill.'],
            'proficiency' => ['label' => 'Proficiency', 'type' => 'select', 'options' => Skill::LEVELS, 'rules' => 'required|integer|between:1,4'],
            'evidence' => ['label' => 'Evidence (optional)', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
            'is_public' => ['label' => 'Show on public portfolio', 'type' => 'select', 'options' => [1 => 'Yes', 0 => 'No (only you)'], 'default' => 1, 'rules' => 'sometimes|boolean'],
        ];
    }
}
