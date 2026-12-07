<?php

namespace App\Services;

use App\Models\Resume;
use App\Models\User;

/** Collects a student's own records for the resume. Used by the builder, the PDF and the AI reviewer. */
class ResumeContent
{
    public function defaults(User $student): Resume
    {
        $profile = $student->profile()->first();

        return new Resume(['template' => 'classic', 'headline' => $profile?->headline, 'summary' => $profile?->bio]);
    }

    public function resume(User $student): Resume
    {
        return $student->resume ?? $this->defaults($student);
    }

    public function options(User $student): array
    {
        return [
            'education' => $student->academicRecords()->orderByDesc('start_year')->get(),
            'experience' => $student->workExperiences()->orderByDesc('start_date')->get(),
            'skills' => $student->studentSkills()->with('skill')->orderByDesc('proficiency')->get(),
            'projects' => $student->projects()->latest('start_date')->get(),
            'achievements' => $student->achievements()->latest('date_awarded')->get(),
        ];
    }

    /** @return array<string, list<int>> Ticked ids per section. Before the first save, everything is ticked. */
    public function selection(User $student, Resume $resume): array
    {
        $saved = $resume->selection;
        $out = [];
        foreach ($this->options($student) as $section => $records) {
            $out[$section] = $saved === null ? $records->pluck('id')->all() : array_map('intval', $saved[$section] ?? []);
        }

        return $out;
    }

    public function build(User $student): array
    {
        $resume = $this->resume($student);
        $selected = $this->selection($student, $resume);
        $options = $this->options($student);
        $pick = fn (string $section) => $options[$section]->whereIn('id', $selected[$section])->values();

        return [
            'student' => $student,
            'resume' => $resume,
            'profile' => $student->profile()->first(),
            'education' => $pick('education'),
            'experience' => $pick('experience'),
            'skills' => $pick('skills'),
            'projects' => $pick('projects')->load('skills.skill'),
            'achievements' => $pick('achievements'),
        ];
    }
}
