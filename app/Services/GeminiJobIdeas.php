<?php

namespace App\Services;

use App\Models\Career;
use App\Models\User;
use RuntimeException;

/**
 * Asks Gemini for job titles and search keywords that fit one of the student's career matches.
 * It does not look for vacancies and must not name companies: the student searches the job sites.
 */
class GeminiJobIdeas
{
    public function __construct(private GeminiClient $client, private StudentCareerContext $context) {}

    /**
     * @return array{titles: list<string>, related: list<string>, keywords: list<string>, levels: list<string>, setups: list<string>}
     *
     * @throws RuntimeException with a message that is safe to show the student.
     */
    public function suggest(User $student, Career $career, array $match): array
    {
        $prompt = "You help a college student in the Philippines find the right job titles and search words.\n"
            ."Based on the selected career, the skills the student has and lacks, their program, projects and experience, suggest job titles that fit an entry-level or fresh-graduate candidate.\n"
            ."Different careers must give different suggestions. Stay close to the selected career; do not suggest unrelated careers.\n"
            ."Suggest titles and search keywords only. Do not name companies, do not say any job is currently open, and do not invent qualifications the student does not have.\n"
            ."Keep every item short (a job title or a few words). No web links. Write in simple English.\n"
            .$this->context->wrap($this->context->content($student, $career, $match));

        $text = ['type' => 'string'];
        $list = ['type' => 'array', 'items' => $text];
        $data = $this->client->generate($prompt, [
            'type' => 'object',
            'properties' => [
                'titles' => $list, 'related' => $list, 'keywords' => $list, 'levels' => $list, 'setups' => $list,
            ],
            'required' => ['titles', 'related', 'keywords', 'levels', 'setups'],
        ]);

        return $this->clean($data);
    }

    private function clean(array $data): array
    {
        $items = function (mixed $value, int $max, int $limit) {
            $seen = [];

            return collect(is_array($value) ? $value : [])
                ->map(fn ($v) => is_string($v) ? mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($v))), 0, $max) : '')
                ->filter(fn ($v) => $v !== '' && ! preg_match('~https?://|www\.|@~i', $v))
                ->filter(function ($v) use (&$seen) {
                    $key = mb_strtolower($v);

                    return ! isset($seen[$key]) && ($seen[$key] = true);
                })
                ->take($limit)->values()->all();
        };

        $ideas = [
            'titles' => $items($data['titles'] ?? null, 80, 6),
            'related' => $items($data['related'] ?? null, 80, 6),
            'keywords' => $items($data['keywords'] ?? null, 60, 10),
            'levels' => $items($data['levels'] ?? null, 40, 3),
            'setups' => $items($data['setups'] ?? null, 40, 3),
        ];

        if (! $ideas['titles']) {
            throw new RuntimeException('The AI had no usable job titles. Try again later.');
        }

        return $ideas;
    }
}
