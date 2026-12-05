<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\GeminiClient;
use App\Services\GeminiPortfolioFeedback;
use Illuminate\Http\Request;
use RuntimeException;

/** AI feedback on the signed-in student's own portfolio. */
class FeedbackController extends Controller
{
    public function show(Request $request, GeminiPortfolioFeedback $feedback)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $student = $request->user();

        return view('student.feedback', [
            'content' => $feedback->content($student),
            'enough' => $feedback->hasEnough($student),
            // Kept for this session only, never written to the database.
            'result' => $request->session()->get('portfolio_feedback.'.$student->id),
        ]);
    }

    public function store(Request $request, GeminiPortfolioFeedback $feedback)
    {
        abort_unless(GeminiClient::enabled(), 404);
        $request->validate(['consent' => 'accepted'], ['consent.accepted' => 'Tick the box to agree before sending.']);
        $student = $request->user();

        if (! $feedback->hasEnough($student)) {
            return back()->withErrors('Add a headline, an about-me text or a project first.');
        }

        try {
            $result = $feedback->review($student);
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        $request->session()->put('portfolio_feedback.'.$student->id, $result);
        AuditLog::record('portfolio.ai_feedback', 'Requested AI portfolio feedback');

        return redirect()->route('student.feedback')->with('status', 'Feedback ready.');
    }
}
