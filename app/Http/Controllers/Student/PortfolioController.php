<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\CareerGoal;
use App\Models\Category;
use App\Models\DevelopmentActivity;
use App\Models\Skill;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\CareerMatcher;
use App\Services\PortfolioCompletion;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Everything here works only on the logged-in student, except the public portfolio. */
class PortfolioController extends Controller
{
    public function dashboard(Request $request, CareerMatcher $matcher, PortfolioCompletion $completion)
    {
        $user = $request->user();
        $matches = $matcher->matches($user);
        $enough = $matcher->hasEnoughData($user);
        $goalIds = $user->careerGoals()->pluck('career_id')->all();

        $recent = collect()
            ->merge($user->projects()->latest('updated_at')->take(5)->get()->map(fn ($r) => ['Project', $r->title, $r->updated_at]))
            ->merge($user->achievements()->latest('updated_at')->take(5)->get()->map(fn ($r) => ['Achievement', $r->title, $r->updated_at]))
            ->merge($user->studentSkills()->with('skill')->latest('updated_at')->take(5)->get()->map(fn ($r) => ['Skill', $r->skill->name, $r->updated_at]))
            ->merge($user->activities()->latest('updated_at')->take(5)->get()->map(fn ($r) => ['Activity', $r->title, $r->updated_at]))
            ->sortByDesc(2)->take(6);

        $goals = $matches->filter(fn ($m) => in_array($m['career']->id, $goalIds));
        $focus = $goals->first() ?? ($enough ? $matches->first() : null);
        $skills = $user->studentSkills()->with('skill')->orderByDesc('proficiency')->get();

        $activityCounts = $user->activities()->pluck('status')->countBy();

        return view('student.dashboard', [
            'progress' => collect(DevelopmentActivity::STATUSES)->map(fn ($label, $key) => ['label' => $label, 'count' => $activityCounts->get($key, 0)])->values(),
            'goalRecords' => $user->careerGoals()->get()->keyBy('career_id'),
            'completion' => $completion->for($user),
            'skills' => $skills,
            'matches' => $enough ? $matches->take(5) : collect(),
            'goals' => $goals,
            'readiness' => $goals->isEmpty() ? null : (int) round($goals->avg('skill_score')),
            'focus' => $focus,
            'recent' => $recent,
        ]);
    }

    public function profile(Request $request)
    {
        return view('student.profile', ['profile' => $request->user()->profile ?? new StudentProfile(['visibility' => 'private'])]);
    }

    public function saveProfile(Request $request)
    {
        $data = $request->validate([
            'headline' => 'nullable|string|max:150',
            'bio' => 'nullable|string|max:2000',
            'program' => 'nullable|string|max:150',
            'year_level' => 'nullable|string|max:50',
            'expected_graduation' => 'nullable|integer|between:1980,2100',
            'visibility' => ['required', Rule::in(['private', 'public'])],
            'show_about' => 'sometimes|boolean',
            'show_program' => 'sometimes|boolean',
            'show_academics' => 'sometimes|boolean',
        ]);

        $profile = $request->user()->profile()->firstOrNew();
        $profile->fill($data);
        // Going private discards the link, so an old shared link never works again.
        $profile->public_token = $data['visibility'] === 'public' ? ($profile->public_token ?? Str::random(40)) : null;
        $profile->save();

        return back()->with('status', 'Profile saved.');
    }

    public function publicView(string $token)
    {
        $profile = StudentProfile::where('public_token', $token)->where('visibility', 'public')->firstOrFail();
        $student = User::where('id', $profile->user_id)->where('is_active', true)->firstOrFail();

        return response()->view('public-portfolio', $this->portfolioData($student, public: true))
            ->header('X-Robots-Tag', 'noindex');
    }

    /** Exactly what visitors would see, even while the portfolio is still private. */
    public function preview(Request $request)
    {
        return view('public-portfolio', $this->portfolioData($request->user(), public: true) + [
            'preview' => true,
            'isPublic' => $request->user()->profile?->visibility === 'public',
        ]);
    }

    public function calibrate(Request $request, CareerMatcher $matcher)
    {
        $preference = $request->user()->preference;

        return view('student.calibrate', [
            'preference' => $preference,
            'weights' => $preference
                ? ['skills' => $preference->weight_skills, 'interests' => $preference->weight_interests, 'work_area' => $preference->weight_work_area]
                : CareerMatcher::DEFAULT_WEIGHTS,
            'interests' => Category::where('type', 'interest')->orderBy('name')->get(),
            'areas' => Category::where('type', 'work_area')->orderBy('name')->get(),
        ]);
    }

    public function saveCalibration(Request $request)
    {
        $data = $request->validate([
            'interests' => 'nullable|array',
            'interests.*' => ['integer', Rule::exists('categories', 'id')->where('type', 'interest')],
            'work_areas' => 'nullable|array',
            'work_areas.*' => ['integer', Rule::exists('categories', 'id')->where('type', 'work_area')],
            'weight_skills' => 'required|integer|between:0,5',
            'weight_interests' => 'required|integer|between:0,5',
            'weight_work_area' => 'required|integer|between:0,5',
        ]);

        if ($data['weight_skills'] + $data['weight_interests'] + $data['weight_work_area'] == 0) {
            return back()->withErrors('At least one priority must be above zero.')->withInput();
        }

        $data['interests'] = array_map('intval', $data['interests'] ?? []);
        $data['work_areas'] = array_map('intval', $data['work_areas'] ?? []);
        $request->user()->preference()->firstOrNew()->fill($data)->save();

        return redirect()->route('student.matches')->with('status', 'Suggestions recalculated with your preferences.');
    }

    /** Catalogue is open to every student, even before there is enough data for scores. */
    public function careers(Request $request)
    {
        $user = $request->user();

        return view('student.careers', [
            'careers' => Career::with('skills', 'interests', 'workArea', 'courses')->where('is_active', true)->orderBy('title')->get(),
            'have' => $user->studentSkills()->pluck('proficiency', 'skill_id'),
            'levels' => Skill::LEVELS,
            'goalIds' => $user->careerGoals()->pluck('career_id')->all(),
        ]);
    }

    public function matches(Request $request, CareerMatcher $matcher)
    {
        $user = $request->user();
        $enough = $matcher->hasEnoughData($user);

        return view('student.matches', [
            'missingInfo' => $matcher->missingInformation($user),
            'matches' => $enough ? $matcher->matches($user) : collect(),
            'aiEnabled' => \App\Services\GeminiClient::enabled(),
            'levels' => Skill::LEVELS,
            'goalIds' => $user->careerGoals()->pluck('career_id')->all(),
        ]);
    }

    public function addGoal(Request $request)
    {
        $data = $request->validate(['career_id' => ['required', Rule::exists('careers', 'id')->where('is_active', true)]]);
        $request->user()->careerGoals()->firstOrCreate($data, ['status' => 'exploring']);

        return back()->with('status', 'Added to your career goals.');
    }

    public function portfolioPdf(Request $request)
    {
        return Pdf::loadView('pdf.portfolio', $this->portfolioData($request->user()))->download('portfolio-summary.pdf');
    }

    public function careerPdf(Request $request, CareerMatcher $matcher)
    {
        $user = $request->user();

        return Pdf::loadView('pdf.career', [
            'student' => $user,
            'matches' => $matcher->hasEnoughData($user) ? $matcher->matches($user)->take(5) : collect(),
            'missingInfo' => $matcher->missingInformation($user),
            'goals' => $user->careerGoals()->with('career')->get(),
            'activities' => $user->activities()->orderBy('status')->get(),
        ])->download('career-development-summary.pdf');
    }

    public function file(Request $request, string $type, string $id)
    {
        $relation = ['projects' => 'projects', 'achievements' => 'achievements'][$type] ?? abort(404);
        $record = $request->user()->{$relation}()->findOrFail($id);
        abort_unless($record->file_path && Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->download($record->file_path, $record->file_name);
    }

    /** With public: true, everything the student hid is removed here, before any view sees it. */
    private function portfolioData(User $student, bool $public = false): array
    {
        $visible = fn ($query) => $public ? $query->where('is_public', true) : $query;
        $profile = $student->profile()->first();

        if ($public && $profile) {
            $profile = clone $profile;
            if (! ($profile->show_about ?? true)) {
                $profile->headline = $profile->bio = null;
            }
            if (! ($profile->show_program ?? true)) {
                $profile->program = $profile->year_level = $profile->expected_graduation = null;
            }
        }
        $showAcademics = ! $public || ($profile?->show_academics ?? true);

        return [
            'student' => $student,
            'public' => $public,
            'profile' => $profile,
            'showAcademics' => (bool) $showAcademics,
            'academics' => $showAcademics ? $student->academicRecords()->orderByDesc('start_year')->get() : collect(),
            'skills' => $visible($student->studentSkills())->with(['skill', 'projects' => $visible])->orderByDesc('proficiency')->get(),
            'projects' => $visible($student->projects())->with(['skills' => $visible, 'skills.skill'])->latest('start_date')->get(),
            'achievements' => $visible($student->achievements())->latest('date_awarded')->get(),
        ];
    }
}
