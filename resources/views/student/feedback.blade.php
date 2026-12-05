@extends('layouts.app')
@section('title', 'AI Portfolio Feedback')
@section('content')
<h1 class="h3 mb-1">AI Portfolio Feedback <span class="badge text-bg-primary fs-6">AI</span></h1>
<p class="text-muted">Tips on how to present your portfolio better. It does not change your portfolio or your career match scores.</p>

@if ($result)
    <section class="card card-body mb-3 border-primary">
        <h2 class="h5">Your feedback</h2>
        <p>{{ $result['summary'] }}</p>
        @if ($result['strengths'])
            <h3 class="h6">What works well</h3>
            <ul>@foreach ($result['strengths'] as $strength)<li>{{ $strength }}</li>@endforeach</ul>
        @endif
        <h3 class="h6">What to improve</h3>
        <ul>
            @foreach ($result['improvements'] as $item)
                <li class="mb-1">@if ($item['area'] !== '')<strong>{{ $item['area'] }}:</strong> @endif{{ $item['tip'] }}</li>
            @endforeach
        </ul>
        <p class="small text-muted mb-0">AI can be wrong. Only add what is true about you. This feedback is not saved after you log out.</p>
    </section>
@endif

<section class="card card-body">
    <h2 class="h5">What will be sent to Google</h2>
    <p class="small text-muted">Your account name, email, school, dates, links and uploaded files are not included.
        Text you typed yourself is included, so check it below and remove anything personal first.</p>
    <pre class="border rounded p-2 small text-wrap-pre">{{ $content }}</pre>

    @if ($enough)
        <form method="POST" action="{{ route('student.feedback.request') }}">
            @csrf
            <label class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="consent" value="1" required>
                I am 18 or older and I agree to send the text above to the AI provider (Google). On the free tier Google may use it to
                improve its products, and human reviewers may read it.
            </label>
            <button class="btn btn-primary">{{ $result ? 'Get new feedback' : 'Get feedback' }}</button>
        </form>
    @else
        <p class="mb-0">Add a headline or about-me text in <a href="{{ route('student.profile') }}">Profile</a>, or add a
            <a href="{{ route('student.projects.index') }}">project</a>, to get feedback.</p>
    @endif
</section>
@endsection
