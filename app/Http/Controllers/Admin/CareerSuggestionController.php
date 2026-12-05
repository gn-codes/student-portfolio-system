<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Career;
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

    public function store(Request $request, GeminiCareerAssistant $assistant)
    {
        abort_unless($assistant::enabled(), 404);

        $career = $this->career($request);
        $title = $career?->title
            ?? $request->validate(['ai_title' => 'required|string|max:150'])['ai_title'];

        if (! $career && Career::whereRaw('LOWER(title) = ?', [mb_strtolower($title)])->exists()) {
            return back()->withErrors('That career already exists. Open it and use "Suggest with AI" there.')->withInput();
        }

        try {
            $suggestion = $assistant->suggest($title);
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        $request->session()->put(self::SESSION, ['career_id' => $career?->id, 'title' => $title] + $suggestion);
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

            foreach ($chosen as $row) {
                $skill = Skill::whereRaw('LOWER(name) = ?', [mb_strtolower($row['name'])])->first()
                    ?? Skill::create(['name' => $row['name'], 'category' => $row['category']]);

                $career->skills()->syncWithoutDetaching([$skill->id => [
                    'required_level' => $row['level'], 'is_required' => (bool) $row['required'],
                ]]);
            }

            return $career;
        });

        $request->session()->forget(self::SESSION);
        AuditLog::record('career.ai_applied', "Saved reviewed AI suggestion ({$chosen->count()} skills): {$career->title}");

        return redirect()->route('admin.careers.edit', $career->id)->with('status', $career->is_active
            ? 'Reviewed suggestion saved.'
            : 'Reviewed suggestion saved. The career is hidden: set "Visible to students" to Yes when ready.');
    }

    public function destroy(Request $request)
    {
        $request->session()->forget(self::SESSION);

        return redirect()->route('admin.careers.index')->with('status', 'Suggestion discarded. Nothing was saved.');
    }

    private function career(Request $request): ?Career
    {
        $id = $request->validate(['career_id' => 'nullable|integer|exists:careers,id'])['career_id'] ?? null;

        return $id ? Career::findOrFail($id) : null;
    }
}
