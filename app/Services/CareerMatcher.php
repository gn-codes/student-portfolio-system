<?php

namespace App\Services;

use App\Models\Career;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Rule-based, explainable career matching. See docs/MATCHING.md.
 */
class CareerMatcher
{
    public const DEFAULT_WEIGHTS = ['skills' => 3, 'interests' => 2, 'work_area' => 1];

    /** Matching rules the Admin can change in Settings. */
    public const DEFAULT_RULES = [
        'required_weight' => 2, 'preferred_weight' => 1,
        'band_strong' => 75, 'band_moderate' => 50, 'band_developing' => 25,
    ];

    private ?array $rules = null;

    public function rules(): array
    {
        if ($this->rules === null) {
            $saved = Setting::whereIn('key', array_keys(self::DEFAULT_RULES))->pluck('value', 'key');
            $this->rules = array_map('intval', array_merge(self::DEFAULT_RULES, $saved->all()));
        }

        return $this->rules;
    }

    /** @return Collection<int, array> sorted by score, best first */
    public function matches(User $user): Collection
    {
        $user->load('studentSkills.projects', 'preference');

        return Career::with('skills', 'interests', 'workArea')
            ->where('is_active', true)->orderBy('title')->get()
            ->map(fn (Career $career) => $this->evaluate($user, $career))
            ->sortByDesc('score')->values();
    }

    /** Reasons the recommendations could be weak, shown to the student. */
    public function missingInformation(User $user): array
    {
        $user->load('studentSkills', 'preference');
        $missing = [];

        if ($user->studentSkills->isEmpty()) {
            $missing[] = 'Add your skills so they can be compared with career requirements.';
        }
        if (empty($user->preference?->interests)) {
            $missing[] = 'Choose your interests in Calibrate Suggestions.';
        }
        if (empty($user->preference?->work_areas)) {
            $missing[] = 'Choose your preferred career fields in Calibrate Suggestions.';
        }

        return $missing;
    }

    public function hasEnoughData(User $user): bool
    {
        return count($this->missingInformation($user)) < 3;
    }

    public function evaluate(User $user, Career $career): array
    {
        $user->loadMissing('studentSkills.projects');
        $levels = $user->studentSkills->pluck('proficiency', 'skill_id');
        $evidence = $user->studentSkills->mapWithKeys(fn ($s) => [$s->skill_id => $s->projects->pluck('title')->all()]);
        $preference = $user->preference;
        $matched = $partial = $missing = [];
        $earned = $possible = 0;

        foreach ($career->skills as $skill) {
            $needed = (int) $skill->pivot->required_level;
            $have = (int) ($levels[$skill->id] ?? 0);
            $weight = $this->rules()[$skill->pivot->is_required ? 'required_weight' : 'preferred_weight'];
            $earned += $weight * min($have / $needed, 1);
            $possible += $weight;
            $row = ['name' => $skill->name, 'have' => $have, 'needed' => $needed, 'required' => (bool) $skill->pivot->is_required,
                'projects' => $evidence[$skill->id] ?? []];

            if ($have >= $needed) {
                $matched[] = $row;
            } elseif ($have > 0) {
                $partial[] = $row;
            } else {
                $missing[] = $row;
            }
        }

        // A component counts only when both the career and the student have data for it.
        $components = [];
        if ($possible > 0) {
            $components['skills'] = $earned / $possible;
        }

        $chosen = array_map('intval', $preference?->interests ?? []);
        $sharedInterests = $career->interests->whereIn('id', $chosen)->pluck('name')->values()->all();
        if ($chosen && $career->interests->isNotEmpty()) {
            $components['interests'] = count($sharedInterests) / $career->interests->count();
        }

        $areas = array_map('intval', $preference?->work_areas ?? []);
        $areaMatches = $career->work_area_id && in_array((int) $career->work_area_id, $areas, true);
        if ($areas && $career->work_area_id) {
            $components['work_area'] = $areaMatches ? 1 : 0;
        }

        $weights = [
            'skills' => $preference?->weight_skills ?? self::DEFAULT_WEIGHTS['skills'],
            'interests' => $preference?->weight_interests ?? self::DEFAULT_WEIGHTS['interests'],
            'work_area' => $preference?->weight_work_area ?? self::DEFAULT_WEIGHTS['work_area'],
        ];

        $total = $sum = 0;
        foreach ($components as $name => $value) {
            $sum += $weights[$name] * $value;
            $total += $weights[$name];
        }
        $score = $total > 0 ? (int) round($sum / $total * 100) : 0;

        $suggestions = [];
        foreach (collect($missing)->merge($partial)->sortByDesc('required')->take(5) as $gap) {
            $suggestions[] = ($gap['have'] ? 'Improve ' : 'Learn ').$gap['name'].' to level '.$gap['needed'].'.';
        }
        if ($career->learning_tips) {
            $suggestions[] = $career->learning_tips;
        }

        return [
            'career' => $career,
            'score' => $score,
            'band' => $this->band($score),
            'skill_score' => (int) round(($components['skills'] ?? 0) * 100),
            'components' => array_map(fn ($v) => (int) round($v * 100), $components),
            'matched' => $matched,
            'partial' => $partial,
            'missing' => $missing,
            'shared_interests' => $sharedInterests,
            'area_matches' => $areaMatches,
            'suggestions' => $suggestions,
            'summary' => $this->explain($matched, $partial, $missing),
        ];
    }

    /** Plain-language account of how the student's current skills relate to a career. */
    private function explain(array $matched, array $partial, array $missing): array
    {
        $all = collect($matched)->concat($partial)->concat($missing);
        if ($all->isEmpty()) {
            return ['This career has no skill requirements yet.'];
        }

        $required = $all->where('required', true);
        $met = collect($matched)->where('required', true);
        $lines = [sprintf('You meet %d of %d listed skills, including %d of %d required skills.', count($matched), $all->count(), $met->count(), $required->count())];

        if ($matched) {
            $lines[] = 'Your strengths for this role: '.collect($matched)->pluck('name')->implode(', ').'.';
        }
        if ($partial) {
            $lines[] = 'You have started on '.collect($partial)->pluck('name')->implode(', ').' but need a higher level.';
        }
        $supported = collect($matched)->concat($partial)->filter(fn ($s) => $s['projects']);
        if ($supported->isNotEmpty()) {
            $lines[] = 'Project evidence: '.$supported->map(fn ($s) => $s['name'].' ('.implode(', ', $s['projects']).')')->implode('; ').'.';
        }

        return $lines;
    }

    public function band(int $score): string
    {
        return match (true) {
            $score >= $this->rules()['band_strong'] => 'Strong',
            $score >= $this->rules()['band_moderate'] => 'Moderate',
            $score >= $this->rules()['band_developing'] => 'Developing',
            default => 'Low',
        };
    }
}
