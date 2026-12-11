@extends('layouts.app')
@section('title', 'Learning Advisor')
@section('content')
<h1 class="h3 mb-1">Learning Advisor <span class="badge text-bg-primary fs-6">AI</span></h1>
<p class="text-muted">Pick a career you want, even if your match is low, and get ideas on what to learn. It does not change your skills or your career match scores.</p>

<form method="GET" action="{{ route('student.learning') }}" class="card card-body mb-3">
    <label class="form-label" for="career">Career I want to pursue</label>
    <div class="d-flex gap-2 flex-wrap">
        <select class="form-select w-auto" id="career" name="career">
            <option value="">Choose a career</option>
            @foreach ($careers as $option)<option value="{{ $option->id }}" @selected($career?->id === $option->id)>{{ $option->title }}</option>@endforeach
        </select>
        <button class="btn btn-outline-primary">Select</button>
    </div>
    @if ($match)<p class="small text-muted mt-2 mb-0">Your current rule-based match for this career: {{ $match['score'] }}% - {{ $match['band'] }}.</p>@endif
</form>

@if ($career && $result)
    @php($priorities = \App\Services\GeminiLearningAdvisor::PRIORITIES)
    <div class="alert alert-info">AI suggestions are not part of your match score and can be wrong. Add only what fits you.</div>
    @foreach ($priorities as $key => $label)
        @php($tools = collect($result['tools'])->where('priority', $key))
        @php($skills = collect($result['skills'])->where('priority', $key))
        @php($projects = collect($result['projects'])->where('priority', $key))
        @if ($tools->isNotEmpty() || $skills->isNotEmpty() || $projects->isNotEmpty())
            <section class="card card-body mb-3 {{ $key === 'high' ? 'border-primary' : '' }}">
                <h2 class="h5">{{ $label }}</h2>
                @foreach (['tools' => ['Tools and technologies', $tools], 'skills' => ['Skills to improve', $skills], 'projects' => ['Practical projects', $projects]] as $group => [$heading, $rows])
                    @if ($rows->isNotEmpty())
                        <h3 class="h6 mt-2">{{ $heading }}</h3>
                        <ul class="list-unstyled">
                            @foreach ($rows as $index => $row)
                                <li class="mb-3">
                                    <div class="d-flex justify-content-between gap-2 flex-wrap">
                                        <strong>{{ $row['name'] ?? $row['title'] }}@if (! empty($row['kind'])) <span class="text-muted fw-normal">({{ $row['kind'] }})</span>@endif
                                            @if (! empty($row['level'])) <span class="text-muted fw-normal">({{ $row['level'] }})</span>@endif</strong>
                                        <form method="POST" action="{{ route('student.learning.activity') }}">@csrf
                                            <input type="hidden" name="career_id" value="{{ $career->id }}">
                                            <input type="hidden" name="group" value="{{ $group }}">
                                            <input type="hidden" name="index" value="{{ $index }}">
                                            <button class="btn btn-sm btn-outline-primary py-0">Add to my activities</button>
                                        </form>
                                    </div>
                                    @if (! empty($row['description']))<div class="small">{{ $row['description'] }}</div>@endif
                                    <div class="small">{{ $row['why'] }}</div>
                                    @if (! empty($row['topics']))<div class="small text-muted">Topics to study: {{ implode(', ', $row['topics']) }}</div>@endif
                                    <form method="GET" action="{{ route('student.learning.open') }}" target="_blank" class="d-flex gap-1 align-items-center mt-1">
                                        <input type="hidden" name="career_id" value="{{ $career->id }}">
                                        <input type="hidden" name="group" value="{{ $group }}">
                                        <input type="hidden" name="index" value="{{ $index }}">
                                        <select class="form-select form-select-sm w-auto" name="platform" aria-label="Learning site">
                                            @foreach (\App\Services\LearningSearchLinks::PLATFORMS as $value => $name)<option value="{{ $value }}">{{ $name }}</option>@endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary py-0">Search to learn</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
            </section>
        @endif
    @endforeach
    <p class="small text-muted">"Search to learn" only opens the site's own search page with the suggested name. It is not an endorsement, and
        some sites (Coursera, Udemy) have paid courses; YouTube and Google have free material.</p>
    <p class="small text-muted">These recommendations are not saved after you log out. "Add to my activities" copies one into your own
        <a href="{{ route('student.activities.index') }}">Skill Development Activities</a> as Planned.</p>
@endif

@if ($career)
    @include('student.partials.ai-consent', [
        'content' => $content, 'enough' => $enough,
        'action' => route('student.learning.request'), 'hidden' => ['career_id' => $career->id],
        'button' => $result ? 'Generate new recommendations' : 'Get recommendations',
        'needs' => 'Add at least one skill or project first, so the advice can fit you.',
    ])
@endif
@endsection
