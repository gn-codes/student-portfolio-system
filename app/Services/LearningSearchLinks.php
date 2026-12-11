<?php

namespace App\Services;

/**
 * Builds plain search-result links on well-known learning sites. The AI never supplies a link or a
 * course name: only the tool, skill or project name it suggested is used as the search text, and only
 * the fixed hosts below can be produced. Some sites (Coursera, Udemy) offer paid courses.
 */
class LearningSearchLinks
{
    public const PLATFORMS = [
        'youtube' => 'YouTube',
        'google' => 'Google',
        'coursera' => 'Coursera',
        'udemy' => 'Udemy',
    ];

    public static function url(string $platform, string $query): ?string
    {
        $q = rawurlencode($query);

        return match ($platform) {
            'youtube' => "https://www.youtube.com/results?search_query={$q}",
            'google' => "https://www.google.com/search?q={$q}",
            'coursera' => "https://www.coursera.org/search?query={$q}",
            'udemy' => "https://www.udemy.com/courses/search/?q={$q}",
            default => null,
        };
    }
}
