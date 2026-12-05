<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\CrudController;
use App\Models\Achievement;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Model;

class AchievementController extends CrudController
{
    protected string $title = 'Achievements and Certificates';

    protected string $route = 'student.achievements';

    protected function query()
    {
        return auth()->user()->achievements();
    }

    protected function columns(): array
    {
        return [
            'Type' => fn ($r) => Achievement::TYPES[$r->type] ?? $r->type,
            'Title' => fn ($r) => $r->title,
            'Issuer' => fn ($r) => $r->issuer,
            'Date' => fn ($r) => $r->date_awarded,
            'Public' => fn ($r) => $r->is_public ? 'Yes' : 'No',
            'File' => fn ($r) => $r->file_path ? new HtmlString('<a href="'.e(route('student.files', ['achievements', $r->id])).'">'.e($r->file_name).'</a>') : '',
        ];
    }

    protected function fields(?Model $item): array
    {
        return [
            'type' => ['label' => 'Type', 'type' => 'select', 'options' => Achievement::TYPES, 'rules' => ['required', Rule::in(array_keys(Achievement::TYPES))]],
            'title' => ['label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'issuer' => ['label' => 'Issuer / organization', 'type' => 'text', 'rules' => 'nullable|string|max:150'],
            'date_awarded' => ['label' => 'Date', 'type' => 'date', 'rules' => 'nullable|date|before_or_equal:today'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
            'is_public' => ['label' => 'Show on public portfolio', 'type' => 'select', 'options' => [1 => 'Yes', 0 => 'No (only you)'], 'default' => 1, 'rules' => 'sometimes|boolean'],
            'attachment' => ['label' => 'Supporting file', 'type' => 'file', 'rules' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048', 'help' => 'PDF, JPG or PNG, up to 2 MB. Do not upload IDs.'],
        ];
    }
}
