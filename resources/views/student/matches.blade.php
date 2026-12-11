@extends('layouts.app')
@section('title', 'Career matches')
@section('content')
<h1 class="h3">Career matches</h1>
<p class="text-muted">Scores come from fixed rules comparing your skills and preferences with each career. They are guidance, not a promise of a job.</p>
@if ($missingInfo)
    <div class="alert alert-info"><strong>To improve your recommendations:</strong>
        <ul class="mb-0">@foreach ($missingInfo as $tip)<li>{{ $tip }}</li>@endforeach</ul></div>
@endif
@foreach ($matches as $match)
    <div class="card card-body mb-3">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <h2 class="h5 mb-0">{{ $match['career']->title }}</h2>
            <span class="badge text-bg-primary align-self-start">{{ $match['score'] }}% - {{ $match['band'] }} match</span>
        </div>
        <p class="mt-2">{{ $match['career']->description }}</p>
        <div class="small mb-2"><strong>Why:</strong>
            @isset($match['components']['skills']) Skills {{ $match['components']['skills'] }}%. @endisset
            @isset($match['components']['interests']) Interests {{ $match['components']['interests'] }}%{{ $match['shared_interests'] ? ' ('.implode(', ', $match['shared_interests']).')' : '' }}. @endisset
            @isset($match['components']['work_area']) {{ $match['area_matches'] ? 'Matches' : 'Does not match' }} your preferred career fields ({{ $match['career']->workArea?->name }}). @endisset
        </div>
        <ul class="small">@foreach ($match['summary'] as $line)<li>{{ $line }}</li>@endforeach</ul>
        <div class="row">
            @foreach (['matched' => 'Matched skills', 'partial' => 'Needs improvement', 'missing' => 'Missing skills'] as $key => $label)
                <div class="col-md-4"><h3 class="h6">{{ $label }}</h3><ul class="small">
                    @forelse ($match[$key] as $skill)
                        <li>{{ $skill['name'] }} ({{ $skill['have'] ? $levels[$skill['have']] : 'none' }} / needs {{ $levels[$skill['needed']] }}){{ $skill['required'] ? '' : ', preferred' }}</li>
                    @empty<li class="text-muted">None</li>@endforelse
                </ul></div>
            @endforeach
        </div>
        @if ($match['suggestions'])<h3 class="h6">Suggested actions</h3><ul class="small">@foreach ($match['suggestions'] as $step)<li>{{ $step }}</li>@endforeach</ul>@endif
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if (in_array($match['career']->id, $goalIds))
                <span class="badge text-bg-success">In your goals</span>
            @else
                <form method="POST" action="{{ route('student.matches.goal') }}">@csrf
                    <input type="hidden" name="career_id" value="{{ $match['career']->id }}">
                    <button class="btn btn-sm btn-outline-primary">Add as career goal</button></form>
            @endif
            @if ($aiEnabled)
                <a class="btn btn-sm btn-outline-primary" href="{{ route('student.jobs', $match['career']) }}">Find Job Opportunities</a>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('student.learning', ['career' => $match['career']->id]) }}">What to learn</a>
            @endif
        </div>
    </div>
@endforeach
@endsection
