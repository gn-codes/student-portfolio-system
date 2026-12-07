@extends('layouts.app')
@section('title', 'Resume Builder')
@section('content')
<h1 class="h3 mb-1">Resume Builder</h1>
<p class="text-muted">Builds a resume from your saved records. It only uses what you have entered, and nothing is added for you.
    Choose what to include, then preview and download it as a PDF.</p>
<div class="alert alert-info small">A resume is private. Items you tick are included even if you hid them from your public portfolio.
    Your email is left out unless you tick it. Check the preview before you send the PDF to anyone.</div>

<form class="card card-body mb-3" method="POST" action="{{ route('student.resume.save') }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="template">Template</label>
            <select class="form-select" id="template" name="template">
                @foreach (\App\Models\Resume::TEMPLATES as $value => $label)
                    <option value="{{ $value }}" @selected(old('template', $resume->template) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="headline">Headline</label>
            <input class="form-control" id="headline" name="headline" maxlength="150" value="{{ old('headline', $resume->headline) }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="summary">Summary</label>
            <textarea class="form-control" id="summary" name="summary" rows="4" maxlength="1500">{{ old('summary', $resume->summary) }}</textarea>
            <div class="form-text">Suggested from your profile. Edit it so it is true and fits the job you want.</div>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="phone">Phone (optional)</label>
            <input class="form-control" id="phone" name="phone" maxlength="40" value="{{ old('phone', $resume->phone) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="location">City / location (optional)</label>
            <input class="form-control" id="location" name="location" maxlength="100" value="{{ old('location', $resume->location) }}">
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <label class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="show_email" value="1" @checked(old('show_email', $resume->show_email))>
                Show my account email ({{ auth()->user()->email }})
            </label>
        </div>
        <div class="col-12">
            <label class="form-label" for="links">Links (optional, one per line, up to 3)</label>
            <textarea class="form-control" id="links" name="links" rows="2" placeholder="https://...">{{ old('links', $resume->links) }}</textarea>
        </div>
    </div>

    <h2 class="h5 mt-4">What to include</h2>
    @php
        $sections = [
            'education' => ['Education', 'student.academics.create', fn ($r) => $r->program.', '.$r->school],
            'experience' => ['Experience', 'student.experience.create', fn ($r) => $r->role.', '.$r->organization],
            'projects' => ['Projects', 'student.projects.create', fn ($r) => $r->title],
            'skills' => ['Skills', 'student.skills.create', fn ($r) => $r->skill->name],
            'achievements' => ['Achievements and certificates', 'student.achievements.create', fn ($r) => $r->title],
        ];
    @endphp
    @foreach ($sections as $key => [$label, $addRoute, $text])
        @php $ticked = old('_token') ? (array) old($key, []) : $selected[$key]; @endphp
        <fieldset class="mb-3">
            <legend class="h6 mb-1">{{ $label }}</legend>
            @forelse ($options[$key] as $record)
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="{{ $key }}[]" value="{{ $record->id }}" @checked(in_array($record->id, array_map('intval', $ticked)))>
                    {{ $text($record) }}
                </label>
            @empty
                <p class="small text-muted mb-0">Nothing saved yet. <a href="{{ route($addRoute) }}">Add one</a>.</p>
            @endforelse
        </fieldset>
    @endforeach

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary">Save resume</button>
        @if ($saved)<a class="btn btn-outline-primary" href="{{ route('student.resume.pdf') }}">Download PDF</a>@endif
        <a class="btn btn-outline-secondary" href="{{ route('student.experience.index') }}">Manage experience</a>
    </div>
</form>

@if ($saved)
    <section class="card card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Preview</h2>
            <a class="small" href="{{ route('student.resume.preview') }}" target="_blank" rel="noopener">Open in a new tab</a>
        </div>
        <iframe class="resume-preview" src="{{ route('student.resume.preview') }}" title="Resume preview" sandbox></iframe>
    </section>
@else
    <p class="text-muted">Save your resume to see the preview and download the PDF.</p>
@endif
@endsection
