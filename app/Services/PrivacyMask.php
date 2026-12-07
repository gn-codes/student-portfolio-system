<?php

namespace App\Services;

use App\Models\User;

/**
 * Best-effort removal of contact details and the student's own name from free text before it is sent
 * to an external AI service. It cannot recognise every kind of personal detail (for example street
 * addresses), so callers must also show the student the exact text and ask for consent.
 */
class PrivacyMask
{
    /** Words that appear on resumes and must not be replaced when they are part of someone's name (for example a demo name). */
    private const COMMON_WORDS = ['student', 'demo', 'assistant', 'junior', 'senior', 'intern', 'manager', 'engineer', 'developer',
        'designer', 'analyst', 'nurse', 'teacher', 'college', 'university', 'school', 'sample', 'example'];

    public static function apply(string $content, User $student): string
    {
        $content = preg_replace('/[^\s@<>]+@[^\s@<>]+\.[^\s@<>]+/u', '[email removed]', $content);
        $content = preg_replace('~(https?://|www\.)\S+~iu', '[link removed]', $content);
        $content = preg_replace('/\+?\d(?:[\s().-]?\d){6,}/u', '[number removed]', $content);

        // Full name first, then each part of it (whole words), except ordinary resume words such as "Student".
        $parts = array_filter(
            preg_split('/\s+/u', trim($student->name)),
            fn ($p) => mb_strlen($p) >= 3 && ! in_array(mb_strtolower($p), self::COMMON_WORDS, true),
        );
        foreach ([trim($student->name), ...$parts] as $name) {
            $content = preg_replace('/(?<![\p{L}])'.preg_quote($name, '/').'(?![\p{L}])/u', '[name]', $content);
        }

        // Keep the text from closing the data markers used in prompts.
        return preg_replace('~</?(portfolio|resume|career)>~i', '', $content);
    }
}
