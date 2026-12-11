<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Career;
use App\Models\Skill;
use App\Services\CareerMatcher;
use App\Services\GeminiClient;
use App\Services\GeminiLearningAdvisor;
use App\Services\LearningSearchLinks;
use App\Services\StudentCareerContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** AI learning suggestions for any career the student wants. It never changes skills or match scores. */
class LearningController extends Controller
{
    public function show(Request $request, CareerMatcher $matcher, StudentCareerContext $context)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $student = $request->user();
        $careers = Career::where('is_active', true)->orderBy('title')->get();
        $career = $careers->firstWhere('id', (int) $request->query('career'));

        return view('student.learning', [
            'careers' => $careers,
            'career' => $career,
            'match' => $career ? $matcher->evaluate($student, $career) : null,
            'content' => $career ? $context->content($student, $career) : null,
            'enough' => $context->hasEnough($student),
            // Kept for this session only, never written to the database.
            'result' => $career ? $request->session()->get($this->key($student->id, $career->id)) : null,
        ]);
    }

    public function store(Request $request, CareerMatcher $matcher, StudentCareerContext $context, GeminiLearningAdvisor $advisor)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $data = $request->validate([
            'career_id' => ['required', Rule::exists('careers', 'id')->where('is_active', true)],
            'consent' => 'accepted',
        ], ['consent.accepted' => 'Tick the box to agree before sending.']);
        $student = $request->user();
        $career = Career::findOrFail($data['career_id']);

        if (! $context->hasEnough($student)) {
            return back()->withErrors('Add a skill or a project first so the advice can fit you.');
        }

        try {
            $result = $advisor->advise($student, $career, $matcher->evaluate($student, $career));
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        $request->session()->put($this->key($student->id, $career->id), $result);
        AuditLog::record('learning.ai_advice', 'Requested AI learning advice for a career');

        return redirect()->route('student.learning', ['career' => $career->id])->with('status', 'Recommendations ready.');
    }

    /** Opens a learning site's own search page for one suggestion. The search text is only the suggested name. */
    public function open(Request $request)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $data = $request->validate([
            'career_id' => ['required', Rule::exists('careers', 'id')->where('is_active', true)],
            'group' => ['required', Rule::in(['tools', 'skills', 'projects'])],
            'index' => 'required|integer|min:0|max:20',
            'platform' => ['required', Rule::in(array_keys(LearningSearchLinks::PLATFORMS))],
        ]);
        $result = $request->session()->get($this->key($request->user()->id, (int) $data['career_id']));
        $item = $result[$data['group']][(int) $data['index']] ?? null;

        if (! $item) {
            return redirect()->route('student.learning', ['career' => $data['career_id']])
                ->withErrors('Generate recommendations first, then pick one of them.');
        }

        $name = $item['name'] ?? $item['title'];
        $query = $data['group'] === 'projects' ? $name.' tutorial' : $name.' tutorial for beginners';

        return redirect()->away(LearningSearchLinks::url($data['platform'], $query));
    }

    /** The student adds one suggestion to their own Skill Development Activities. Nothing else is changed. */
    public function addActivity(Request $request)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $data = $request->validate([
            'career_id' => ['required', Rule::exists('careers', 'id')->where('is_active', true)],
            'group' => ['required', Rule::in(['tools', 'skills', 'projects'])],
            'index' => 'required|integer|min:0|max:20',
        ]);
        $student = $request->user();
        $result = $request->session()->get($this->key($student->id, (int) $data['career_id']));
        $item = $result[$data['group']][(int) $data['index']] ?? null;

        if (! $item) {
            return back()->withErrors('Generate recommendations first, then add one of them.');
        }

        $title = mb_substr(match ($data['group']) {
            'projects' => 'Build: '.$item['title'],
            default => 'Learn: '.$item['name'],
        }, 0, 150);

        if ($student->activities()->where('title', $title)->exists()) {
            return back()->with('status', 'That activity is already in your list.');
        }

        $notes = $item['why'];
        if (! empty($item['topics'])) {
            $notes .= "\nTopics: ".implode('; ', $item['topics']);
        }
        if (! empty($item['description'])) {
            $notes = $item['description']."\n".$notes;
        }

        $name = $item['name'] ?? null;
        $skill = $name ? Skill::whereRaw('lower(name) = ?', [mb_strtolower($name)])->first() : null;

        $student->activities()->create([
            'title' => $title,
            'skill_id' => $skill?->id,
            'status' => 'planned',
            'notes' => mb_substr(trim($notes), 0, 2000),
        ]);

        return back()->with('status', 'Added to your Skill Development Activities.');
    }

    private function key(int $studentId, int $careerId): string
    {
        return 'learning.'.$studentId.'.'.$careerId;
    }
}
