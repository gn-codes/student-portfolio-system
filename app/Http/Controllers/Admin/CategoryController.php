<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CrudController;
use App\Models\AuditLog;
use App\Models\Career;
use App\Models\CareerPreference;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Model;

class CategoryController extends CrudController
{
    protected const AUDIT = 'option';

    protected string $title = 'Interests, Career Fields and Courses';

    protected string $route = 'admin.categories';

    private const TYPES = ['interest' => 'Interest', 'work_area' => 'Career field', 'course' => 'Course'];

    protected function query()
    {
        return Category::query();
    }

    protected function columns(): array
    {
        return ['Type' => fn ($r) => self::TYPES[$r->type], 'Name' => fn ($r) => $r->name];
    }

    protected function fields(?Model $item): array
    {
        $fields = [
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:100',
                Rule::unique('categories')->where('type', $item?->type ?? request('type'))->ignore($item?->id)]],
        ];

        // The type cannot change after creation, so existing links stay valid.
        if (! $item) {
            $fields = ['type' => ['label' => 'Type', 'type' => 'select', 'options' => self::TYPES, 'rules' => ['required', Rule::in(array_keys(self::TYPES))]]] + $fields;
        }

        return $fields;
    }

    protected function blockDelete(Model $item): ?string
    {
        $used = Career::where('work_area_id', $item->id)->exists()
            || DB::table('career_category')->where('category_id', $item->id)->exists()
            || DB::table('career_course')->where('category_id', $item->id)->exists()
            || CareerPreference::all()->contains(fn ($p) => in_array($item->id, array_map('intval', array_merge($p->interests, $p->work_areas)), true));

        return $used ? 'This option is in use and cannot be deleted.' : null;
    }

    protected function saved(Model $item, string $event): void
    {
        AuditLog::record(static::AUDIT.'.'.$event, ucfirst($event).' '.static::AUDIT.': '.($item->title ?? $item->name));
    }
}
