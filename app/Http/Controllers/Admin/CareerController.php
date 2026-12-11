<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\AuditLog;
use App\Models\Career;
use App\Models\CareerGoal;
use App\Models\Category;
use App\Models\Skill;
use App\Services\GeminiCareerAssistant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Model;

class CareerController extends CrudController
{
    protected const AUDIT = 'career';

    protected string $title = 'Career Catalogue';

    protected string $route = 'admin.careers';

    protected function query()
    {
        return Career::query();
    }

    protected function columns(): array
    {
        return [
            'Title' => fn ($r) => $r->title,
            'Career field' => fn ($r) => $r->workArea?->name,
            'Courses' => fn ($r) => $r->courses()->count() ?: 'All',
            'Skills' => fn ($r) => $r->skills()->count(),
            'Status' => fn ($r) => $r->is_active ? 'Active' : 'Hidden',
        ];
    }

    protected function fields(?Model $item): array
    {
        $interests = Category::where('type', 'interest')->orderBy('name')->pluck('name', 'id')->all();
        $areas = Category::where('type', 'work_area')->orderBy('name')->pluck('name', 'id')->all();
        $courses = Category::where('type', 'course')->orderBy('name')->pluck('name', 'id')->all();

        return [
            'title' => ['label' => 'Title', 'type' => 'text', 'rules' => ['required', 'string', 'max:150', Rule::unique('careers')->ignore($item?->id)]],
            'description' => ['label' => 'Role description', 'type' => 'textarea', 'rules' => 'required|string|max:3000'],
            'learning_tips' => ['label' => 'Suggested learning actions', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
            'work_area_id' => ['label' => 'Career field', 'help' => 'The kind of work this career belongs to, such as Education or Healthcare.', 'type' => 'select', 'options' => $areas, 'rules' => ['nullable', Rule::in(array_keys($areas))]],
            'interests' => ['label' => 'Related interests', 'type' => 'multi', 'options' => $interests, 'rules' => 'nullable|array', 'each' => [Rule::in(array_keys($interests))]],
            'courses' => ['label' => 'Related courses', 'type' => 'multi', 'options' => $courses, 'rules' => 'nullable|array', 'each' => [Rule::in(array_keys($courses))],
                'help' => 'Leave all unticked if this career applies to every course. Courses are for information only and do not change career match scores. Add courses under Options.'],
            'is_active' => ['label' => 'Visible to students', 'type' => 'select', 'options' => [1 => 'Yes', 0 => 'No'], 'rules' => 'required|boolean'],
        ];
    }

    protected function form(?Model $item)
    {
        $view = parent::form($item);

        if (GeminiCareerAssistant::enabled()) {
            $view->with(['top' => 'admin.career-ai', 'courseOptions' => Category::where('type', 'course')->orderBy('name')->get()]);
        }

        return $item ? $view->with([
            'extra' => 'admin.career-skills',
            'skills' => Skill::orderBy('name')->get(),
        ]) : $view;
    }

    public function store(Request $request)
    {
        $item = new Career;
        $this->save($request, $item, 'created');

        return redirect()->route('admin.careers.edit', $item->id)->with('status', 'Career saved. Now add its skill requirements.');
    }

    protected function blockDelete(Model $item): ?string
    {
        return CareerGoal::where('career_id', $item->id)->exists()
            ? 'Students have this career as a goal. Hide it instead of deleting.' : null;
    }

    public function addSkill(Request $request, Career $career)
    {
        $data = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'required_level' => 'required|integer|between:1,4',
            'is_required' => 'required|boolean',
        ]);
        $career->skills()->syncWithoutDetaching([$data['skill_id'] => [
            'required_level' => $data['required_level'], 'is_required' => $data['is_required'],
        ]]);
        AuditLog::record('career.skill_saved', 'Updated skill requirements: '.$career->title);

        return back()->with('status', 'Skill requirement saved.');
    }

    public function removeSkill(Career $career, Skill $skill)
    {
        $career->skills()->detach($skill->id);
        AuditLog::record('career.skill_removed', 'Removed a skill requirement: '.$career->title);

        return back()->with('status', 'Skill requirement removed.');
    }

    protected function saved(Model $item, string $event): void
    {
        AuditLog::record(static::AUDIT.'.'.$event, ucfirst($event).' '.static::AUDIT.': '.($item->title ?? $item->name));
    }
}
