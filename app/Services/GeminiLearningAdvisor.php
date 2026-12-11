<?php

namespace App\Services;

use App\Models\Career;
use App\Models\User;
use RuntimeException;

/**
 * Asks Gemini what a student could learn for a career they want, whatever their match score is.
 * It only suggests. Nothing is changed or stored; the student may add a suggestion to their own
 * development activities by clicking a button.
 */
class GeminiLearningAdvisor
{
    public const PRIORITIES = ['high' => 'High priority', 'recommended' => 'Recommended', 'optional' => 'Optional'];

    public function __construct(private GeminiClient $client, private StudentCareerContext $context) {}

    /**
     * @return array{tools: list<array>, skills: list<array>, projects: list<array>}
     *
     * @throws RuntimeException with a message that is safe to show the student.
     */
    public function advise(User $student, Career $career, array $match): array
    {
        $prompt = "You are a supportive learning advisor for a college student in the Philippines who wants this career.\n"
            ."Recommend what to learn to move toward the selected career: tools and technologies (languages, frameworks, development tools, databases, others that fit this career), "
            ."skills to improve, specific topics to study for each tool, and beginner or intermediate practical projects.\n"
            ."Give every item a priority (high, recommended or optional) and say in one or two sentences why it matters for this career and this student's gaps.\n"
            ."Use only what the data says about the student. Never claim the student already has a skill or experience that is not listed. "
            ."Do not recommend specific courses, websites or links. Write in simple English.\n"
            .$this->context->wrap($this->context->content($student, $career, $match));

        $text = ['type' => 'string'];
        $base = ['priority' => $text, 'why' => $text];
        $data = $this->client->generate($prompt, [
            'type' => 'object',
            'properties' => [
                'tools' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['name' => $text, 'kind' => $text, 'topics' => ['type' => 'array', 'items' => $text]] + $base,
                    'required' => ['name', 'kind', 'topics', 'priority', 'why'],
                ]],
                'skills' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['name' => $text] + $base,
                    'required' => ['name', 'priority', 'why'],
                ]],
                'projects' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['title' => $text, 'description' => $text, 'level' => $text] + $base,
                    'required' => ['title', 'description', 'level', 'priority', 'why'],
                ]],
            ],
            'required' => ['tools', 'skills', 'projects'],
        ]);

        return $this->clean($data);
    }

    private function clean(array $data): array
    {
        $text = fn (mixed $v, int $max) => is_string($v) ? mb_substr(trim(preg_replace('/[ \t]+/u', ' ', strip_tags($v))), 0, $max) : '';
        $priority = fn (mixed $v) => is_string($v) && isset(self::PRIORITIES[mb_strtolower(trim($v))]) ? mb_strtolower(trim($v)) : 'recommended';
        $rows = fn (mixed $v, int $limit) => collect(is_array($v) ? $v : [])->filter(fn ($r) => is_array($r))->take($limit);
        $noLinks = fn (string $v) => (bool) preg_match('~https?://|www\.~i', $v);

        $tools = $rows($data['tools'] ?? null, 8)->map(fn ($r) => [
            'name' => $text($r['name'] ?? null, 80),
            'kind' => $text($r['kind'] ?? null, 40),
            'topics' => collect(is_array($r['topics'] ?? null) ? $r['topics'] : [])->map(fn ($t) => $text($t, 100))->filter()->take(5)->values()->all(),
            'priority' => $priority($r['priority'] ?? null),
            'why' => $text($r['why'] ?? null, 400),
        ])->filter(fn ($r) => $r['name'] !== '' && ! $noLinks($r['name'].$r['why']))->values()->all();

        $skills = $rows($data['skills'] ?? null, 6)->map(fn ($r) => [
            'name' => $text($r['name'] ?? null, 80),
            'priority' => $priority($r['priority'] ?? null),
            'why' => $text($r['why'] ?? null, 400),
        ])->filter(fn ($r) => $r['name'] !== '' && ! $noLinks($r['name'].$r['why']))->values()->all();

        $projects = $rows($data['projects'] ?? null, 4)->map(fn ($r) => [
            'title' => $text($r['title'] ?? null, 100),
            'description' => $text($r['description'] ?? null, 500),
            'level' => $text($r['level'] ?? null, 30),
            'priority' => $priority($r['priority'] ?? null),
            'why' => $text($r['why'] ?? null, 400),
        ])->filter(fn ($r) => $r['title'] !== '' && ! $noLinks($r['title'].$r['description'].$r['why']))->values()->all();

        if (! $tools && ! $skills && ! $projects) {
            throw new RuntimeException('The AI had no usable recommendations. Try again later.');
        }

        return compact('tools', 'skills', 'projects');
    }
}
