<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\CrudController;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Model;

class ProjectController extends CrudController
{
    protected string $title = 'Projects';

    protected string $route = 'student.projects';

    protected function query()
    {
        return auth()->user()->projects();
    }

    protected function columns(): array
    {
        return [
            'Title' => fn ($r) => $r->title,
            'Role' => fn ($r) => $r->role,
            'Technologies' => fn ($r) => $r->technologies,
            'Skills' => fn ($r) => $r->skills()->with('skill')->get()->pluck('skill.name')->implode(', '),
            'Public' => fn ($r) => $r->is_public ? 'Yes' : 'No',
            'File' => fn ($r) => $r->file_path ? new HtmlString('<a href="'.e(route('student.files', ['projects', $r->id])).'">'.e($r->file_name).'</a>') : '',
        ];
    }

    protected function fields(?Model $item): array
    {
        $skills = auth()->user()->studentSkills()->with('skill')->get()->sortBy('skill.name')->pluck('skill.name', 'id')->all();

        return [
            'title' => ['label' => 'Title', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'required|string|max:3000'],
            'role' => ['label' => 'Your role', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
            'technologies' => ['label' => 'Technologies used', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
            'start_date' => ['label' => 'Start date', 'type' => 'date', 'rules' => 'nullable|date'],
            'end_date' => ['label' => 'End date', 'type' => 'date', 'rules' => 'nullable|date|after_or_equal:start_date'],
            'link' => ['label' => 'Link (https://...)', 'type' => 'url', 'rules' => 'nullable|url:http,https|max:255'],
            'skills' => ['label' => 'Skills this project demonstrates', 'type' => 'multi', 'options' => $skills, 'rules' => 'nullable|array',
                'each' => [Rule::in(array_keys($skills))], 'help' => 'Only skills you added under My Skills are listed.'],
            'is_public' => ['label' => 'Show on public portfolio', 'type' => 'select', 'options' => [1 => 'Yes', 0 => 'No (only you)'], 'default' => 1, 'rules' => 'sometimes|boolean'],
            'attachment' => ['label' => 'Supporting file', 'type' => 'file', 'rules' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048', 'help' => 'PDF, JPG or PNG, up to 2 MB.'],
        ];
    }
}
