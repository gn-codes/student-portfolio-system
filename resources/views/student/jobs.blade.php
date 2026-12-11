@extends('layouts.app')
@section('title', 'Find Job Opportunities')
@section('content')
<h1 class="h3 mb-1">Find Job Opportunities <span class="badge text-bg-primary fs-6">AI</span></h1>
<p class="text-muted">Job titles and search words for your career match <strong>{{ $career->title }}</strong>
    ({{ $match['score'] }}% - {{ $match['band'] }}). <a href="{{ route('student.matches') }}">Back to matches</a></p>

<div class="alert alert-info">These are <strong>search ideas, not actual vacancies</strong>. The AI does not know which jobs are open.
    Use the buttons to search on the job site yourself.</div>

@if ($result)
    <section class="card card-body mb-3 border-primary">
        <div class="row g-3">
            @foreach (['titles' => 'Recommended job titles', 'related' => 'Related job positions', 'keywords' => 'Suggested search keywords'] as $key => $label)
                @if ($result[$key])
                    <div class="col-md-4">
                        <h2 class="h6">{{ $label }}</h2>
                        <ul class="list-unstyled mb-0">
                            @foreach ($result[$key] as $item)
                                <li class="d-flex justify-content-between gap-2 align-items-start mb-1">
                                    <span>{{ $item }}</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0" data-copy="{{ $item }}">Copy</button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </div>
        <div class="row g-3 mt-1">
            @if ($result['levels'])
                <div class="col-md-6"><h2 class="h6">Recommended experience level</h2><p class="mb-0">{{ implode(', ', $result['levels']) }}</p></div>
            @endif
            @if ($result['setups'])
                <div class="col-md-6"><h2 class="h6">Suggested work setup</h2><p class="mb-0">{{ implode(', ', $result['setups']) }}</p></div>
            @endif
        </div>

        <hr>
        <h2 class="h6">Search on a job site</h2>
        <form method="GET" action="{{ route('student.jobs.open', $career) }}" target="_blank" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1" for="title">Job title or keyword</label>
                <select class="form-select" id="title" name="title">
                    @foreach ([...$result['titles'], ...$result['related'], ...$result['keywords']] as $item)<option>{{ $item }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="platform">Job site</label>
                <select class="form-select" id="platform" name="platform">
                    @foreach ($platforms as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1" for="location">Place (your choice)</label>
                <input class="form-control" id="location" name="location" value="Philippines" maxlength="60">
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
        </form>
        <p class="small text-muted mt-2 mb-0">The place is used only in the search link and is not sent to the AI. The job site opens in a new tab;
            its own rules apply there. AI can be wrong. These suggestions are not saved after you log out.</p>
    </section>
@endif

@include('student.partials.ai-consent', [
    'content' => $content, 'enough' => $enough,
    'action' => route('student.jobs.request', $career), 'button' => $result ? 'Generate new suggestions' : 'Generate suggestions',
    'needs' => 'Add at least one skill or project first, so the suggestions can fit you.',
])
@endsection
