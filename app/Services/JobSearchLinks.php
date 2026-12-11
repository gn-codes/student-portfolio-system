<?php

namespace App\Services;

/**
 * Builds plain search-result links for job websites. There is no integration: the link only opens the
 * site's own search page with a job title and a place, and the student looks for real openings there.
 * Only the fixed hosts below can ever be produced, and values are URL-encoded.
 */
class JobSearchLinks
{
    public const PLATFORMS = [
        'jobstreet' => 'JobStreet',
        'indeed' => 'Indeed',
        'linkedin' => 'LinkedIn',
        'jooble' => 'Jooble',
    ];

    public static function url(string $platform, string $keywords, string $location): ?string
    {
        $q = rawurlencode($keywords);
        $where = rawurlencode($location);

        return match ($platform) {
            'jobstreet' => "https://ph.jobstreet.com/jobs?keywords={$q}&where={$where}",
            'indeed' => "https://ph.indeed.com/jobs?q={$q}&l={$where}",
            'linkedin' => "https://www.linkedin.com/jobs/search/?keywords={$q}&location={$where}",
            'jooble' => "https://ph.jooble.org/SearchResult?ukw={$q}&rgns={$where}",
            default => null,
        };
    }
}
