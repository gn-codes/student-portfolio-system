@extends('layouts.app')
@section('title', 'Student Dashboard')
@section('content')
<h1 class="h3">Student Dashboard</h1>
<p>Welcome, {{ auth()->user()->name }}.</p>
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach (['Projects' => 'student.projects.index', 'Certificates' => 'student.achievements.index', 'Career matches' => 'student.matches', 'Profile settings' => 'student.profile', 'Public preview' => 'student.preview'] as $label => $name)
        <a class="btn btn-outline-primary btn-sm" href="{{ route($name) }}">{{ $label }}</a>
    @endforeach
    <a class="btn btn-primary btn-sm" href="{{ route('student.reports.portfolio') }}">Portfolio PDF</a>
    <a class="btn btn-primary btn-sm" href="{{ route('student.reports.career') }}">Career PDF</a>
</div>
<div class="row g-3">
    <div class="col-md-6"><div class="card card-body h-100">
        <h2 class="h5">Portfolio completion</h2>
        <div class="stat">{{ $completion['percent'] }}%</div>
        <div class="progress mb-2" role="progressbar" aria-label="Portfolio completion" aria-valuenow="{{ $completion['percent'] }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" style="width: {{ $completion['percent'] }}%"></div></div>
        <ul class="list-unstyled small mb-0">
            @foreach ($completion['checklist'] as $item)
                <li class="mb-1">
                    @if ($item['done'])<span class="badge text-bg-success">Done</span> {{ $item['label'] }}
                    @else<span class="badge text-bg-warning">To do</span> <a href="{{ route($item['route']) }}">{{ $item['label'] }}</a>: {{ $item['tip'] }}@endif
                </li>
            @endforeach
        </ul>
        @if ($completion['extra'])<div class="alert alert-info small mt-2 mb-0">{{ $completion['extra'] }}</div>@endif
    </div></div>
    <div class="col-md-6"><div class="card card-body h-100">
        <h2 class="h5">Career readiness</h2>
        @if ($readiness === null)<p class="text-muted">Set a career goal to track your skill readiness.</p>
        @else<div class="stat">{{ $readiness }}%</div><p class="small text-muted">Average skill readiness for your goals: {{ $goals->pluck('career.title')->implode(', ') }}</p>@endif
        <h3 class="h6">Recommended next steps</h3>
        @if ($focus && $focus['suggestions'])
            <div class="small text-muted">For {{ $focus['career']->title }}</div>
            <ul class="mb-0">@foreach (array_slice($focus['suggestions'], 0, 3) as $step)<li>{{ $step }}</li>@endforeach</ul>
        @else
            <p class="mb-0">Add your skills and <a href="{{ route('student.calibrate') }}">calibrate your suggestions</a>.</p>
        @endif
    </div></div>
    <div class="col-lg-6"><div class="card card-body h-100">
        <h2 class="h5">Skills summary</h2>
        @if ($skills->isEmpty())<p class="text-muted">No skills yet.</p>
        @else<div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'bar', 'label' => 'Level (1-4)', 'max' => 4, 'labels' => $skills->take(8)->map(fn ($s) => $s->skill->name)->values(), 'values' => $skills->take(8)->pluck('proficiency')->values()]) }}"></canvas></div>@endif
    </div></div>
    <div class="col-lg-6"><div class="card card-body h-100">
        <h2 class="h5">Top career matches</h2>
        @if ($matches->isEmpty())<p class="text-muted">Not enough information yet.</p>
        @else<div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'bar', 'label' => 'Match %', 'max' => 100, 'labels' => $matches->map(fn ($m) => $m['career']->title)->values(), 'values' => $matches->pluck('score')->values()]) }}"></canvas></div>@endif
    </div></div>
    <div class="col-lg-6"><div class="card card-body h-100">
        <h2 class="h5">Career goal progress</h2>
        @forelse ($goals as $goal)
            <div class="d-flex justify-content-between small"><span>{{ $goal['career']->title }} ({{ \App\Models\CareerGoal::STATUSES[$goalRecords[$goal['career']->id]->status] }})</span><span>{{ $goal['skill_score'] }}%</span></div>
            <div class="progress mb-3" role="progressbar" aria-label="Readiness for {{ $goal['career']->title }}" aria-valuenow="{{ $goal['skill_score'] }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {{ $goal['skill_score'] }}%"></div></div>
        @empty
            <p class="text-muted">No active goals yet. <a href="{{ route('student.careers') }}">Browse careers</a>.</p>
        @endforelse
    </div></div>
    <div class="col-lg-6"><div class="card card-body h-100">
        <h2 class="h5">Development activities</h2>
        @if ($progress->sum('count') === 0)<p class="text-muted">No activities yet. <a href="{{ route('student.activities.create') }}">Add one</a>.</p>
        @else
            <p class="small mb-2">{{ $progress->last()['count'] }} of {{ $progress->sum('count') }} completed</p>
            <div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'bar', 'label' => 'Activities', 'labels' => $progress->pluck('label'), 'values' => $progress->pluck('count')]) }}"></canvas></div>
        @endif
    </div></div>
    <div class="col-12"><div class="card card-body">
        <h2 class="h5">Recent activity</h2>
        @forelse ($recent as [$kind, $label, $when])
            <div class="border-bottom py-1"><span class="badge text-bg-secondary">{{ $kind }}</span> {{ $label }} <span class="text-muted small">{{ $when->diffForHumans() }}</span></div>
        @empty<p class="text-muted mb-0">Nothing yet.</p>@endforelse
    </div></div>
</div>
@endsection
