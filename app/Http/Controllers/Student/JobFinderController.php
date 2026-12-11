<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Career;
use App\Services\CareerMatcher;
use App\Services\GeminiClient;
use App\Services\GeminiJobIdeas;
use App\Services\JobSearchLinks;
use App\Services\StudentCareerContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * AI job titles and search words for one of the student's own career matches.
 * It never lists vacancies: the student opens the job site's own search page.
 */
class JobFinderController extends Controller
{
    public function show(Request $request, Career $career, CareerMatcher $matcher, StudentCareerContext $context)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $student = $request->user();

        if ($blocked = $this->blocked($student, $career, $matcher)) {
            return $blocked;
        }

        return view('student.jobs', [
            'career' => $career,
            'match' => $matcher->evaluate($student, $career),
            'content' => $context->content($student, $career),
            'enough' => $context->hasEnough($student),
            // Kept for this session only, never written to the database.
            'result' => $request->session()->get($this->key($student->id, $career)),
            'platforms' => JobSearchLinks::PLATFORMS,
        ]);
    }

    public function store(Request $request, Career $career, CareerMatcher $matcher, StudentCareerContext $context, GeminiJobIdeas $ideas)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $request->validate(['consent' => 'accepted'], ['consent.accepted' => 'Tick the box to agree before sending.']);
        $student = $request->user();

        if ($blocked = $this->blocked($student, $career, $matcher)) {
            return $blocked;
        }

        try {
            $result = $ideas->suggest($student, $career, $matcher->evaluate($student, $career));
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        $request->session()->put($this->key($student->id, $career), $result);
        AuditLog::record('jobs.ai_ideas', 'Requested AI job ideas for a career match');

        return redirect()->route('student.jobs', $career)->with('status', 'Job ideas ready.');
    }

    /** Sends the student to the chosen job site's own search page. Only fixed hosts are possible. */
    public function open(Request $request, Career $career)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $data = $request->validate([
            'title' => 'required|string|max:80',
            'platform' => ['required', Rule::in(array_keys(JobSearchLinks::PLATFORMS))],
            'location' => 'nullable|string|max:60',
        ]);

        $result = $request->session()->get($this->key($request->user()->id, $career));
        $allowed = collect($result ? [...$result['titles'], ...$result['related'], ...$result['keywords']] : []);
        if (! $allowed->contains($data['title'])) {
            return redirect()->route('student.jobs', $career)->withErrors('Generate suggestions first, then pick one of them.');
        }

        $location = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($data['location'] ?? '')))) ?: 'Philippines';

        return redirect()->away(JobSearchLinks::url($data['platform'], $data['title'], $location));
    }

    private function blocked($student, Career $career, CareerMatcher $matcher)
    {
        abort_unless($career->is_active, 404);

        if (! $matcher->hasEnoughData($student)) {
            return redirect()->route('student.matches')->withErrors('Complete your skills and preferences first so your career matches can be shown.');
        }

        return null;
    }

    private function key(int $studentId, Career $career): string
    {
        return 'job_ideas.'.$studentId.'.'.$career->id;
    }
}
