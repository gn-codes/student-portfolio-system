<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Resume;
use App\Services\ResumeContent;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Builds a resume only from the signed-in student's own saved records and what they type here. */
class ResumeController extends Controller
{
    public function edit(Request $request, ResumeContent $content)
    {
        $student = $request->user();
        $resume = $content->resume($student);

        return view('student.resume', [
            'resume' => $resume,
            'saved' => $student->resume !== null,
            'options' => $content->options($student),
            'selected' => $content->selection($student, $resume),
        ]);
    }

    public function save(Request $request)
    {
        $student = $request->user();
        $own = fn (string $table) => Rule::exists($table, 'id')->where('user_id', $student->id);

        $data = $request->validate([
            'template' => ['required', Rule::in(array_keys(Resume::TEMPLATES))],
            'headline' => 'nullable|string|max:150',
            'summary' => 'nullable|string|max:1500',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\s.-]*$/'],
            'location' => 'nullable|string|max:100',
            'show_email' => 'nullable|boolean',
            'links' => ['nullable', 'string', 'max:600', function ($attribute, $value, $fail) {
                $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $value))));
                if (count($lines) > 3) {
                    return $fail('Add at most 3 links.');
                }
                foreach ($lines as $line) {
                    if (! preg_match('~^https?://~i', $line) || ! filter_var($line, FILTER_VALIDATE_URL)) {
                        return $fail('Each link must be a full web address starting with http:// or https://.');
                    }
                }
            }],
            'education' => 'nullable|array|max:20', 'education.*' => ['integer', $own('academic_records')],
            'experience' => 'nullable|array|max:20', 'experience.*' => ['integer', $own('work_experiences')],
            'skills' => 'nullable|array|max:60', 'skills.*' => ['integer', $own('student_skills')],
            'projects' => 'nullable|array|max:30', 'projects.*' => ['integer', $own('projects')],
            'achievements' => 'nullable|array|max:30', 'achievements.*' => ['integer', $own('achievements')],
        ]);

        $selection = [];
        foreach (Resume::SECTIONS as $section) {
            $selection[$section] = array_map('intval', $data[$section] ?? []);
        }

        $student->resume()->updateOrCreate([], [
            'template' => $data['template'],
            'headline' => $data['headline'] ?? null,
            'summary' => $data['summary'] ?? null,
            'phone' => $data['phone'] ?? null,
            'location' => $data['location'] ?? null,
            'show_email' => (bool) ($data['show_email'] ?? false),
            'links' => $data['links'] ?? null,
            'selection' => $selection,
        ]);

        return redirect()->route('student.resume')->with('status', 'Resume saved.');
    }

    public function preview(Request $request, ResumeContent $content)
    {
        return view('pdf.resume', $content->build($request->user()) + ['screen' => true]);
    }

    public function pdf(Request $request, ResumeContent $content)
    {
        abort_unless($request->user()->resume, 404);

        return Pdf::loadView('pdf.resume', $content->build($request->user()))->download('resume.pdf');
    }
}
