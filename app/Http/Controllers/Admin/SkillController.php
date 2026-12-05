<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\AuditLog;
use App\Models\DevelopmentActivity;
use App\Models\Skill;
use App\Models\StudentSkill;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Model;

class SkillController extends CrudController
{
    protected const AUDIT = 'skill';

    protected string $title = 'Skill Catalogue';

    protected string $route = 'admin.skills';

    protected function query()
    {
        return Skill::query();
    }

    protected function columns(): array
    {
        return ['Name' => fn ($r) => $r->name, 'Category' => fn ($r) => $r->category];
    }

    protected function fields(?Model $item): array
    {
        return [
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:100', Rule::unique('skills')->ignore($item?->id)]],
            'category' => ['label' => 'Category', 'type' => 'text', 'rules' => 'required|string|max:100'],
        ];
    }

    protected function blockDelete(Model $item): ?string
    {
        $used = StudentSkill::where('skill_id', $item->id)->exists()
            || DevelopmentActivity::where('skill_id', $item->id)->exists()
            || DB::table('career_skill')->where('skill_id', $item->id)->exists();

        return $used ? 'This skill is in use by a student or career and cannot be deleted.' : null;
    }

    protected function saved(Model $item, string $event): void
    {
        AuditLog::record(static::AUDIT.'.'.$event, ucfirst($event).' '.static::AUDIT.': '.($item->title ?? $item->name));
    }
}
