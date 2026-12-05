<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\CrudController;

use Illuminate\Database\Eloquent\Model;

class AcademicController extends CrudController
{
    protected string $title = 'Educational Background';

    protected string $route = 'student.academics';

    protected function query()
    {
        return auth()->user()->academicRecords();
    }

    protected function columns(): array
    {
        return [
            'School' => fn ($r) => $r->school,
            'Program' => fn ($r) => $r->program,
            'Years' => fn ($r) => $r->start_year.' - '.($r->end_year ?? 'present'),
            'Honors' => fn ($r) => $r->honors,
        ];
    }

    protected function fields(?Model $item): array
    {
        return [
            'school' => ['label' => 'School', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'program' => ['label' => 'Program / strand', 'type' => 'text', 'rules' => 'required|string|max:150'],
            'start_year' => ['label' => 'Start year', 'type' => 'number', 'rules' => 'required|integer|between:1980,2100'],
            'end_year' => ['label' => 'End year (blank if ongoing)', 'type' => 'number', 'rules' => 'nullable|integer|between:1980,2100|gte:start_year'],
            'honors' => ['label' => 'Honors', 'type' => 'text', 'rules' => 'nullable|string|max:150'],
            'notes' => ['label' => 'Notes', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
        ];
    }
}
