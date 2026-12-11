<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Career;
use App\Models\Category;
use App\Models\Skill;
use App\Services\GeminiCareerAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Admin-only: ask the AI for a draft, review it, then save what was approved. */
class CareerSuggestionController extends Controller
{
    private const SESSION = 'career_suggestion';

    private const COURSE_SESSION = 'career_course_ideas';

    /** Step 1: careers that fit a course (existing or typed). Nothing is saved. */
    public function courseIdeas(Request $request, GeminiCareerAssistant $assistant)
    {
        abort_unless($assistant::enabled(), 404);
        $data = $request->validate([
            'course_id' => ['nullable', Rule::exists('categories', 'id')->where('type', 'course')],
            'course_name' => 'nullable|string|max:100',
        ]);
        $course = $this->courseFrom($data);
        $name = $course?->name ?? trim(strip_tags((string) ($data['course_name'] ?? '')));

        if ($name === '') {
            return back()->withErrors('Choose a course or type one first.')->withInput();
        }

        try {
            $ideas = $assistant->suggestCareers($name);
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        $request->session()->put(self::COURSE_SESSION, ['course_id' => $course?->id, 'course' => $name, 'careers' => $ideas]);
        AuditLog::record('career.ai_course_ideas', 'Requested AI career ideas for a course: '.$name);

        return redirect()->route('admin.careers.course-ideas');
    }

    /** Step 2: the Admin picks one idea or types a custom career. */
    public function showCourseIdeas(Request $request)
    {
        $ideas = $request->session()->get(self::COURSE_SESSION);

        return $ideas ? view('admin.career-course-ideas', ['ideas' => $ideas]) : redirect()->route('admin.careers.index');
    }

    public function store(Request $request, GeminiCareerAssistant $assistant)
    {
        abort_unless($assistant::enabled(), 404);

        $career = $this->career($request);
        $course = $this->startCourse($request);
        $title = $career?->title
            ?? $request->validate(['ai_title' => 'required|string|max:150'])['ai_title'];

        if (! $career && Career::whereRaw('LOWER(title) = ?', [mb_strtolower($title)])->exists()) {
            return back()->withErrors('That career already exists. Open it and use "Suggest with AI" there.')->withInput();
        }

        try {
            $suggestion = $assistant->suggest($title, $course['name'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        $request->session()->put(self::SESSION, ['career_id' => $career?->id, 'title' => $title, 'course' => $course] + $suggestion);
        AuditLog::record('career.ai_suggested', 'Requested an AI suggestion: '.$title);

        return redirect()->route('admin.careers.suggestion');
    }

    public function show(Request $request)
    {
        $suggestion = $request->session()->get(self::SESSION);

        if (! $suggestion) {
            return redirect()->route('admin.careers.index');
        }

        return view('admin.career-suggestion', [
            'suggestion' => $suggestion,
            'career' => $suggestion['career_id'] ? Career::with('skills')->findOrFail($suggestion['career_id']) : null,
            'existing' => Skill::pluck('name')->map(fn ($n) => mb_strtolower($n))->all(),
            'courses' => Category::where('type', 'course')->orderBy('name')->get(),
            'workAreas' => Category::where('type', 'work_area')->orderBy('name')->get(),
            'interestOptions' => Category::where('type', 'interest')->orderBy('name')->get(),
        ]);
    }

    public function apply(Request $request)
    {
        $career = $this->career($request);

        $data = $request->validate([
            'title' => [Rule::excludeIf((bool) $career), 'required', 'string', 'max:150', Rule::unique('careers')],
            'replace_text' => 'nullable|boolean',
            'description' => 'required|string|max:3000',
            'learning_tips' => 'nullable|string|max:2000',
            'skills' => 'required|array|max:10',
            'skills.*.include' => 'nullable|boolean',
            'skills.*.name' => 'required|string|max:100',
            'skills.*.category' => 'required|string|max:100',
            'skills.*.level' => 'required|integer|between:1,4',
            'skills.*.required' => 'required|boolean',
            'work_area_id' => ['nullable', Rule::exists('categories', 'id')->where('type', 'work_area')],
            'add_new_work_area' => 'nullable|boolean',
            'new_work_area' => 'nullable|string|max:100',
            'interests' => 'nullable|array|max:20',
            'interests.*' => [Rule::exists('categories', 'id')->where('type', 'interest')],
            'new_interests' => 'nullable|array|max:2',
            'new_interests.*.name' => 'required|string|max:100',
            'new_interests.*.include' => 'nullable|boolean',
            'courses' => 'nullable|array',
            'courses.*' => [Rule::exists('categories', 'id')->where('type', 'course')],
            'add_new_course' => 'nullable|boolean',
            'new_course' => 'nullable|string|max:100',
        ]);

        $chosen = collect($data['skills'])->filter(fn ($s) => ! empty($s['include']));

        if ($chosen->isEmpty() && ! ($career && ! empty($data['replace_text']))) {
            return back()->withErrors('Tick at least one skill to save.')->withInput();
        }

        $career = DB::transaction(function () use ($career, $data, $chosen) {
            $text = ['description' => $data['description'], 'learning_tips' => $data['learning_tips'] ?? null];

            if (! $career) {
                // New AI-assisted careers stay hidden until the Admin publishes them.
                $career = Career::create(['title' => $data['title'], 'is_active' => false] + $text);
            } elseif (! empty($data['replace_text'])) {
                $career->update($text);
            }

            // Work area and interests count in career matching, so only what the Admin ticked is saved.
            // An existing career keeps its own work area.
            $areaName = trim(strip_tags((string) ($data['new_work_area'] ?? '')));
            $areaId = ! empty($data['add_new_work_area']) && $areaName !== ''
                ? Category::firstOrCreate(['type' => 'work_area', 'name' => $areaName])->id
                : ($data['work_area_id'] ?? null);
            if ($areaId && ! $career->work_area_id) {
                $career->update(['work_area_id' => $areaId]);
            }

            $interestIds = $data['interests'] ?? [];
            foreach ($data['new_interests'] ?? [] as $row) {
                $name = trim(strip_tags($row['name']));
                if (! empty($row['include']) && $name !== '') {
                    $interestIds[] = Category::firstOrCreate(['type' => 'interest', 'name' => $name])->id;
                }
            }
            $career->interests()->syncWithoutDetaching($interestIds);

            // Courses are information only. A career with no course applies to every course.
            $courseIds = $data['courses'] ?? [];
            $newCourse = trim(strip_tags((string) ($data['new_course'] ?? '')));
            if (! empty($data['add_new_course']) && $newCourse !== '') {
                $courseIds[] = Category::firstOrCreate(['type' => 'course', 'name' => $newCourse])->id;
            }
            $career->courses()->syncWithoutDetaching($courseIds);

            foreach ($chosen as $row) {
                $skill = Skill::whereRaw('LOWER(name) = ?', [mb_strtolower($row['name'])])->first()
                    ?? Skill::create(['name' => $row['name'], 'category' => $row['category']]);

                $career->skills()->syncWithoutDetaching([$skill->id => [
                    'required_level' => $row['level'], 'is_required' => (bool) $row['required'],
                ]]);
            }

            return $career;
        });

        $request->session()->forget([self::SESSION, self::COURSE_SESSION]);
        AuditLog::record('career.ai_applied', "Saved reviewed AI suggestion ({$chosen->count()} skills): {$career->title}");

        return redirect()->route('admin.careers.edit', $career->id)->with('status', $career->is_active
            ? 'Reviewed suggestion saved.'
            : 'Reviewed suggestion saved. The career is hidden: set "Visible to students" to Yes when ready.');
    }

    public function destroy(Request $request)
    {
        $request->session()->forget([self::SESSION, self::COURSE_SESSION]);

        return redirect()->route('admin.careers.index')->with('status', 'Suggestion discarded. Nothing was saved.');
    }

    /** The course chosen in step 1, if any: ['id' => int|null, 'name' => string]. */
    private function startCourse(Request $request): ?array
    {
        $data = $request->validate([
            'course_id' => ['nullable', Rule::exists('categories', 'id')->where('type', 'course')],
            'course_name' => 'nullable|string|max:100',
        ]);
        $course = $this->courseFrom($data);
        $name = $course?->name ?? trim(strip_tags((string) ($data['course_name'] ?? '')));

        return $name === '' ? null : ['id' => $course?->id, 'name' => $name];
    }

    /** The chosen course, or an existing course whose name was typed (ignoring capital letters). */
    private function courseFrom(array $data): ?Category
    {
        if (! empty($data['course_id'])) {
            return Category::find($data['course_id']);
        }
        $typed = trim(strip_tags((string) ($data['course_name'] ?? '')));

        return $typed === '' ? null : Category::where('type', 'course')->whereRaw('LOWER(name) = ?', [mb_strtolower($typed)])->first();
    }

    private function career(Request $request): ?Career
    {
        $id = $request->validate(['career_id' => 'nullable|integer|exists:careers,id'])['career_id'] ?? null;

        return $id ? Career::findOrFail($id) : null;
    }
}
