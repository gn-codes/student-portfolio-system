@extends('layouts.app')
@section('title', 'Careers for a course')
@section('content')
<h1 class="h3 mb-1">Careers for {{ $ideas['course'] }}</h1>
<div class="alert alert-warning">AI can be wrong. These are ideas only: pick one to draft, or type your own. Nothing is saved or published yet.</div>

@php $hidden = ['course_id' => $ideas['course_id'], 'course_name' => $ideas['course_id'] ? null : $ideas['course']]; @endphp
@foreach ($ideas['careers'] as $idea)
    <div class="card card-body mb-2">
        <div class="d-flex justify-content-between gap-2 flex-wrap align-items-start">
            <div><strong>{{ $idea['title'] }}</strong>
                @if ($idea['reason'] !== '')<div class="small text-muted">{{ $idea['reason'] }}</div>@endif</div>
            @if ($idea['exists'])
                <div><span class="badge text-bg-secondary">Already in the catalogue</span>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.careers.edit', $idea['exists']) }}">Open it</a></div>
            @else
                <form method="POST" action="{{ route('admin.careers.suggest') }}">@csrf
                    <input type="hidden" name="ai_title" value="{{ $idea['title'] }}">
                    @foreach ($hidden as $name => $value)@if ($value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif @endforeach
                    <button class="btn btn-sm btn-outline-primary">Draft this career</button>
                </form>
            @endif
        </div>
    </div>
@endforeach

<form class="card card-body mt-3 mb-3" method="POST" action="{{ route('admin.careers.suggest') }}">@csrf
    @foreach ($hidden as $name => $value)@if ($value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif @endforeach
    <label class="form-label" for="ai_title">Or enter your own career</label>
    <div class="d-flex gap-2 flex-wrap">
        <input class="form-control w-auto flex-grow-1" id="ai_title" name="ai_title" maxlength="150" required value="{{ old('ai_title') }}" placeholder="Career title">
        <button class="btn btn-outline-primary">Draft my own career</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.careers.suggestion.discard') }}">
    @csrf @method('DELETE')<button class="btn btn-outline-secondary">Discard and go back</button>
</form>
@endsection
