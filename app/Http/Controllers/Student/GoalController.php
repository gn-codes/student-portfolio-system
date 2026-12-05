<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\CrudController;
use App\Models\Career;
use App\Models\CareerGoal;
use App\Services\CareerMatcher;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Model;

class GoalController extends CrudController
{
    protected string $title = 'Career Goals';

    protected string $route = 'student.goals';

    protected function query()
    {
        return auth()->user()->careerGoals();
    }

    protected function columns(): array
    {
        $matcher = app(CareerMatcher::class);
        $user = auth()->user()->load('studentSkills', 'preference');

        return [
            'Career' => fn ($r) => $r->career->title,
            'Status' => fn ($r) => CareerGoal::STATUSES[$r->status],
            'Skill readiness' => fn ($r) => $matcher->evaluate($user, $r->career)['skill_score'].'%',
            'Target date' => fn ($r) => $r->target_date,
        ];
    }

    protected function fields(?Model $item): array
    {
        $careers = Career::where('is_active', true)->orWhere('id', $item?->career_id)->orderBy('title')->pluck('title', 'id')->all();

        return [
            'career_id' => ['label' => 'Career', 'type' => 'select', 'options' => $careers,
                'rules' => ['required', Rule::in(array_keys($careers)), Rule::unique('career_goals')->where('user_id', auth()->id())->ignore($item?->id)]],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => CareerGoal::STATUSES, 'rules' => ['required', Rule::in(array_keys(CareerGoal::STATUSES))]],
            'target_date' => ['label' => 'Target date', 'type' => 'date', 'rules' => 'nullable|date'],
            'notes' => ['label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
        ];
    }
}
