<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Career;
use App\Services\GeminiClient;
use App\Services\GeminiResumeReviewer;
use App\Services\ResumeFileReader;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** AI review of the signed-in student's own resume. Read-only: it never edits the resume. */
class ResumeReviewController extends Controller
{
    private const SESSION = 'resume_review.';

    public function show(Request $request, GeminiResumeReviewer $reviewer)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $student = $request->user();

        return view('student.resume-review', [
            'builderText' => $reviewer->builderText($student),
            'careers' => Career::where('is_active', true)->orderBy('title')->get(['id', 'title']),
            'result' => $request->session()->get(self::SESSION.$student->id),
            'max' => GeminiResumeReviewer::MAX_PASTED,
            'fileTypes' => ResumeFileReader::extensions(),
        ]);
    }

    /** Reads text out of an uploaded file for the student to check. Nothing is sent to the AI and the file is not kept. */
    public function upload(Request $request, GeminiResumeReviewer $reviewer, ResumeFileReader $reader)
    {
        abort_unless(GeminiClient::enabled(), 404);

        $request->validate([
            'resume_file' => ['required', 'file', 'max:2048', 'extensions:'.implode(',', ResumeFileReader::extensions())],
        ], [
            'resume_file.max' => 'The file is too large (2 MB at most).',
            'resume_file.extensions' => 'Upload a .'.implode(', .', ResumeFileReader::extensions()).' file.',
        ]);

        try {
            $text = $reader->read($request->file('resume_file'));
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        $masked = $reviewer->maskPasted($text, $request->user());
        $note = mb_strlen($text) > GeminiResumeReviewer::MAX_PASTED ? ' It was long, so only the first '.number_format(GeminiResumeReviewer::MAX_PASTED).' characters are kept.' : '';

        return redirect()->route('student.review')->withInput(['source' => 'paste', 'pasted' => $masked])
            ->with('status', 'Text read from your file. Check it below, remove anything personal, then send it.'.$note);
    }

    public function store(Request $request, GeminiResumeReviewer $reviewer)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $student = $request->user();

        $data = $request->validate([
            'source' => ['required', Rule::in(['builder', 'paste'])],
            'pasted' => ['required_if:source,paste', 'nullable', 'string', 'min:80', 'max:'.GeminiResumeReviewer::MAX_PASTED],
            'career_id' => ['nullable', 'integer', Rule::exists('careers', 'id')->where('is_active', true)],
            'consent' => 'accepted',
        ], [
            'consent.accepted' => 'Tick the box to agree before sending.',
            'pasted.required_if' => 'Paste your resume text first.',
            'pasted.min' => 'Paste more of your resume (at least 80 characters).',
        ]);

        if ($data['source'] === 'builder') {
            $text = $reviewer->builderText($student);
            if ($text === null) {
                return back()->withErrors('Save a resume in the Resume Builder first, or paste your resume text.')->withInput();
            }
        } else {
            $text = $reviewer->maskPasted($data['pasted'], $student);
        }

        $career = ! empty($data['career_id']) ? Career::with('skills')->find($data['career_id']) : null;

        try {
            $result = $reviewer->review($text, $career);
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        $request->session()->put(self::SESSION.$student->id, $result + ['source' => $data['source'], 'career' => $career?->title]);
        AuditLog::record('resume.ai_review', 'Requested an AI resume review');

        return redirect()->route('student.review')->with('status', 'Review ready.');
    }
}
