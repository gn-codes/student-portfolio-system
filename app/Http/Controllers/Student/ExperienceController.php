<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\CrudController;
use Illuminate\Database\Eloquent\Model;

/** Work, internship, volunteer or organisation experience that the student writes themselves. */
class ExperienceController extends CrudController
{
    protected string $title = 'Experience';

    protected string $route = 'student.experience';

    protected function query()
    {
        return auth()->user()->workExperiences();
    }

    protected function columns(): array
    {
        return [
            'Role' => fn ($r) => $r->role,
            'Organization' => fn ($r) => $r->organization,
            'Period' => fn ($r) => ($r->start_date ?? '?').' - '.($r->end_date ?? 'present'),
        ];
    }

    protected function fields(?Model $item): array
    {
        return [
            'role' => ['label' => 'Role / position', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'organization' => ['label' => 'Company or organization', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'start_date' => ['label' => 'Start date', 'type' => 'date', 'rules' => 'nullable|date'],
            'end_date' => ['label' => 'End date (blank if ongoing)', 'type' => 'date', 'rules' => 'nullable|date|after_or_equal:start_date'],
            'description' => ['label' => 'What you did', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000',
                'help' => 'Write only what is true. Internships, volunteering and student organizations count.'],
        ];
    }
}
