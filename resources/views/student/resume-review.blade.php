@extends('layouts.app')
@section('title', 'AI Resume Review')
@section('content')
<h1 class="h3 mb-1">AI Resume Review <span class="badge text-bg-primary fs-6">AI</span></h1>
<p class="text-muted">Suggestions on structure, clarity and relevance. It never changes your resume: you decide what to edit in the
    <a href="{{ route('student.resume') }}">Resume Builder</a>.</p>

@if ($result)
    <section class="card card-body mb-3 border-primary">
        <h2 class="h5">Your review
            <span class="small text-muted fw-normal">({{ $result['source'] === 'builder' ? 'saved resume' : 'pasted text' }}{{ $result['career'] ? ', compared with '.$result['career'] : '' }})</span></h2>
        <p>{{ $result['summary'] }}</p>
        @if ($result['strengths'])
            <h3 class="h6">What works well</h3>
            <ul>@foreach ($result['strengths'] as $strength)<li>{{ $strength }}</li>@endforeach</ul>
        @endif
        <h3 class="h6">What to improve</h3>
        <ul>@foreach ($result['improvements'] as $item)<li class="mb-1">@if ($item['area'] !== '')<strong>{{ $item['area'] }}:</strong> @endif{{ $item['tip'] }}</li>@endforeach</ul>
        @if ($result['career_fit'])
            <h3 class="h6">Fit with {{ $result['career'] }}</h3>
            <p>{{ $result['career_fit']['summary'] }}</p>
            <div class="row">
                @if ($result['career_fit']['matched'])
                    <div class="col-md-6"><strong>Already shown</strong><ul>@foreach ($result['career_fit']['matched'] as $m)<li>{{ $m }}</li>@endforeach</ul></div>
                @endif
                @if ($result['career_fit']['gaps'])
                    <div class="col-md-6"><strong>Not shown yet</strong><ul>@foreach ($result['career_fit']['gaps'] as $g)<li>{{ $g }}</li>@endforeach</ul></div>
                @endif
            </div>
        @endif
        <p class="small text-muted mb-0">AI can be wrong. Only add what is true about you. This review is not saved after you log out.</p>
    </section>
@endif

<form class="card card-body mb-3" method="POST" enctype="multipart/form-data" action="{{ route('student.review.upload') }}">
    @csrf
    <h2 class="h5">Have a resume file?</h2>
    <label class="form-label" for="resume_file">Upload a .{{ implode(', .', $fileTypes) }} file (2 MB at most)</label>
    <div class="d-flex flex-wrap gap-2">
        <input class="form-control" style="min-width:0;flex:1 1 14rem" id="resume_file" name="resume_file" type="file" accept="{{ '.'.implode(',.', $fileTypes) }}" required>
        <button class="btn btn-outline-primary">Read file</button>
    </div>
    <div class="form-text">The file is only read to get its text. It is not saved and nothing is sent to the AI yet:
        the text appears below for you to check first.
        @unless (in_array('pdf', $fileTypes)) PDF files are not supported on this installation. Save your resume as .docx, or copy its text. @endunless</div>
</form>

<form class="card card-body" method="POST" action="{{ route('student.review.request') }}">
    @csrf
    <h2 class="h5">What to review</h2>
    <label class="form-check mb-1">
        <input class="form-check-input" type="radio" name="source" value="builder" @checked(old('source', $builderText ? 'builder' : 'paste') === 'builder') @disabled(! $builderText)>
        My saved resume from the Resume Builder
        @unless ($builderText)<span class="text-muted">(save one first)</span>@endunless
    </label>
    <label class="form-check mb-3">
        <input class="form-check-input" type="radio" name="source" value="paste" @checked(old('source', $builderText ? 'builder' : 'paste') === 'paste')>
        Text from an uploaded file or pasted
    </label>

    @if ($builderText)
        <details class="mb-3">
            <summary>Text that will be sent from your saved resume</summary>
            <p class="small text-muted mt-2">Your name, email, phone, location, links and school are not included.</p>
            <pre class="border rounded p-2 small text-wrap-pre">{{ $builderText }}</pre>
        </details>
    @endif

    <div class="mb-3">
        <label class="form-label" for="pasted">Resume text (this is exactly what will be sent)</label>
        <textarea class="form-control" id="pasted" name="pasted" rows="8" maxlength="{{ $max }}">{{ old('pasted') }}</textarea>
        <div class="form-text">Up to {{ number_format($max) }} characters. Emails, links, phone numbers and your name are replaced before sending, but
            not street addresses or ID numbers, so delete those yourself. </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="career_id">Compare with a career (optional)</label>
        <select class="form-select" id="career_id" name="career_id">
            <option value="">No comparison</option>
            @foreach ($careers as $career)
                <option value="{{ $career->id }}" @selected((string) old('career_id') === (string) $career->id)>{{ $career->title }}</option>
            @endforeach
        </select>
        <div class="form-text">Only the career's title, description and required skills from the catalogue are sent.</div>
    </div>

    <label class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="consent" value="1" required>
        I am 18 or older and I agree to send this text to the AI provider (Google). On the free tier Google may use it to improve its
        products, and human reviewers may read it.
    </label>
    <div><button class="btn btn-primary">{{ $result ? 'Get a new review' : 'Review my resume' }}</button></div>
</form>
@endsection
