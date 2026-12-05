@extends('layouts.app')
@section('title', 'Review AI suggestion')
@section('content')
<h1 class="h3 mb-1">Review AI suggestion: {{ $suggestion['title'] }}</h1>
<div class="alert alert-warning">AI can be wrong. Check every item, edit what needs fixing, and untick what you do not want. Nothing is saved yet.</div>

<form class="card card-body mb-3" method="POST" action="{{ route('admin.careers.suggestion.apply') }}">
    @csrf
    @if ($career)
        <input type="hidden" name="career_id" value="{{ $career->id }}">
        <p class="mb-2"><strong>Current description:</strong> {{ $career->description }}</p>
        <label class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="replace_text" value="1" @checked(old('replace_text'))>
            Replace the current description and learning actions with the text below
        </label>
    @else
        <div class="mb-3"><label class="form-label" for="title">Title</label>
            <input class="form-control" id="title" name="title" value="{{ old('title', $suggestion['title']) }}"></div>
    @endif

    <div class="mb-3"><label class="form-label" for="description">Role description</label>
        <textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $suggestion['description']) }}</textarea></div>
    <div class="mb-3"><label class="form-label" for="learning_tips">Suggested learning actions</label>
        <textarea class="form-control" id="learning_tips" name="learning_tips" rows="4">{{ old('learning_tips', $suggestion['learning_tips']) }}</textarea></div>

    <h2 class="h5">Suggested skills</h2>
    @foreach ($suggestion['skills'] as $i => $skill)
        @php
            $current = $career?->skills->first(fn ($s) => mb_strtolower($s->name) === mb_strtolower($skill['name']));
            $submitted = old('skills') !== null;
        @endphp
        <div class="border rounded p-2 mb-2">
            <label class="form-check mb-1">
                <input class="form-check-input" type="checkbox" name="skills[{{ $i }}][include]" value="1"
                    @checked($submitted ? old("skills.$i.include") : ! $current)>
                <strong>{{ $skill['name'] }}</strong>
                <span class="text-muted small">({{ $skill['category'] }})</span>
                @if ($current)
                    <span class="badge text-bg-secondary">Already added at level {{ $current->pivot->required_level }}</span>
                @elseif (! in_array(mb_strtolower($skill['name']), $existing))
                    <span class="badge text-bg-info">New skill</span>
                @endif
            </label>
            <input type="hidden" name="skills[{{ $i }}][name]" value="{{ $skill['name'] }}">
            <input type="hidden" name="skills[{{ $i }}][category]" value="{{ $skill['category'] }}">
            <div class="row g-2">
                <div class="col-sm-6"><select class="form-select form-select-sm" name="skills[{{ $i }}][level]" aria-label="Level for {{ $skill['name'] }}">
                    @foreach (\App\Models\Skill::LEVELS as $value => $label)
                        <option value="{{ $value }}" @selected((int) old("skills.$i.level", $skill['level']) === $value)>{{ $label }}</option>
                    @endforeach
                </select></div>
                <div class="col-sm-6"><select class="form-select form-select-sm" name="skills[{{ $i }}][required]" aria-label="Importance of {{ $skill['name'] }}">
                    <option value="1" @selected(old("skills.$i.required", (int) $skill['required']) == 1)>Required</option>
                    <option value="0" @selected(old("skills.$i.required", (int) $skill['required']) == 0)>Preferred</option>
                </select></div>
            </div>
        </div>
    @endforeach

    <div class="mt-2"><button class="btn btn-primary">Save approved items</button></div>
</form>

<form method="POST" action="{{ route('admin.careers.suggestion.discard') }}">
    @csrf @method('DELETE')<button class="btn btn-outline-secondary">Discard suggestion</button>
</form>
@endsection
