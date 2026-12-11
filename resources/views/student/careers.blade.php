@extends('layouts.app')
@section('title', 'Career catalogue')
@section('content')
<h1 class="h3">Career catalogue</h1>
<p class="text-muted">Explore roles and the skills they need. See <a href="{{ route('student.matches') }}">Matches</a> for your personal scores.</p>
@forelse ($careers as $career)
    <div class="card card-body mb-3">
        <h2 class="h5">{{ $career->title }}</h2>
        <p>{{ $career->description }}</p>
        <p class="small text-muted mb-1">Courses: {{ $career->courses->pluck('name')->implode(', ') ?: 'Applies to every course' }}</p>
        <p class="small text-muted mb-2">Career field: {{ $career->workArea?->name ?? 'Not set' }} | Interests: {{ $career->interests->pluck('name')->implode(', ') ?: 'Not set' }}</p>
        <ul class="small">
            @forelse ($career->skills as $skill)
                <li>{{ $skill->name }}: {{ $levels[$skill->pivot->required_level] }} ({{ $skill->pivot->is_required ? 'Required' : 'Preferred' }}). Your level: {{ $levels[$have[$skill->id] ?? 0] ?? 'not added' }}</li>
            @empty<li class="text-muted">No skills listed yet.</li>@endforelse
        </ul>
        @if ($career->learning_tips)<p class="small"><strong>Learning actions:</strong> {{ $career->learning_tips }}</p>@endif
        @if (in_array($career->id, $goalIds))
            <div><span class="badge text-bg-success">In your goals</span></div>
        @else
            <form method="POST" action="{{ route('student.matches.goal') }}">@csrf
                <input type="hidden" name="career_id" value="{{ $career->id }}">
                <button class="btn btn-sm btn-outline-primary">Add as career goal</button></form>
        @endif
    </div>
@empty
    <p class="text-muted">The Admin has not added careers yet.</p>
@endforelse
@endsection
