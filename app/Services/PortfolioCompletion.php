<?php

namespace App\Services;

use App\Models\User;

class PortfolioCompletion
{
    public function for(User $user): array
    {
        $profile = $user->profile()->first();

        // label => [done, suggestion, route]
        $items = [
            'Headline and bio' => [filled($profile?->headline) && filled($profile?->bio), 'Introduce yourself and the work you want to do.', 'student.profile'],
            'Program and year level' => [filled($profile?->program) && filled($profile?->year_level), 'Tell readers what you study.', 'student.profile'],
            'Educational background' => [$user->academicRecords()->exists(), 'Add your school and program.', 'student.academics.index'],
            'At least 3 skills' => [$user->studentSkills()->count() >= 3, 'Skills drive your career matches.', 'student.skills.index'],
            'A project' => [$user->projects()->exists(), 'Show something you built or contributed to.', 'student.projects.index'],
            'An achievement or certificate' => [$user->achievements()->exists(), 'Add a certificate, award or activity.', 'student.achievements.index'],
            'Career preferences' => [$user->preference()->exists(), 'Choose interests and career fields.', 'student.calibrate'],
            'A career goal' => [$user->careerGoals()->exists(), 'Pick a career to work towards.', 'student.careers'],
        ];
        $checklist = collect($items)->map(fn ($item, $label) => ['label' => $label, 'done' => $item[0], 'tip' => $item[1], 'route' => $item[2]])->values();

        // An extra tip that does not change the percentage.
        $unsupported = $user->studentSkills()->doesntHave('projects')->count();

        return [
            'percent' => (int) round($checklist->where('done', true)->count() / $checklist->count() * 100),
            'checklist' => $checklist->all(),
            'extra' => $unsupported ? "{$unsupported} of your skills have no project as evidence yet. Edit a project and tick the skills it demonstrates." : null,
        ];
    }
}
