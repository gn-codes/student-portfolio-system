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

    @php
        $area = $suggestion['work_area'] ?? null;
        $hasArea = $career && $career->work_area_id;
        $areaSubmitted = old('title') !== null || old('work_area_id') !== null || old('add_new_work_area') !== null;
        $suggestedInterestIds = collect($suggestion['interests'] ?? [])->pluck('id')->filter()->all();
        $newInterests = collect($suggestion['interests'] ?? [])->filter(fn ($i) => ! $i['id'])->values();
    @endphp
    <h2 class="h5">Career field and interests</h2>
    <p class="small text-muted">These help match students to this career, so they can change its match score. Tick only what fits.
        New names are created only when you save.</p>
    @if ($hasArea)
        <p class="small mb-3">This career already has the career field <strong>{{ $career->workArea?->name }}</strong>; it will not be changed.</p>
    @else
        <div class="mb-3">
            <label class="form-label" for="work_area_id">Career field</label>
            <select class="form-select" id="work_area_id" name="work_area_id">
                <option value="">None</option>
                @foreach ($workAreas as $option)
                    <option value="{{ $option->id }}" @selected((string) ($areaSubmitted ? old('work_area_id') : ($area['id'] ?? '')) === (string) $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
            <div class="form-text">The kind of work this career belongs to, such as Education or Healthcare.</div>
            @if ($area && ! $area['id'])
                <label class="form-check mt-1"><input type="hidden" name="new_work_area" value="{{ $area['name'] }}">
                    <input class="form-check-input" type="checkbox" name="add_new_work_area" value="1" @checked($areaSubmitted ? old('add_new_work_area') : true)>
                    <span class="badge text-bg-info">New career field</span> Create "{{ $area['name'] }}" and use it</label>
            @endif
        </div>
    @endif
    <div class="mb-3">
        <div class="form-label">Interests</div>
        @foreach ($interestOptions as $option)
            <label class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="interests[]" value="{{ $option->id }}"
                    @checked($areaSubmitted ? in_array($option->id, old('interests', [])) : in_array($option->id, $suggestedInterestIds))> {{ $option->name }}
            </label>
        @endforeach
        @foreach ($newInterests as $i => $interest)
            <div class="form-check mt-1">
                <input type="hidden" name="new_interests[{{ $i }}][name]" value="{{ $interest['name'] }}">
                <label class="form-check-label"><input class="form-check-input" type="checkbox" name="new_interests[{{ $i }}][include]" value="1"
                    @checked($areaSubmitted ? old("new_interests.$i.include") : true)>
                    <span class="badge text-bg-info">New interest</span> Create "{{ $interest['name'] }}" and use it</label>
            </div>
        @endforeach
    </div>

    <h2 class="h5">Related courses</h2>
    <p class="small text-muted">Tick the courses this career fits. Leave all unticked if it applies to every course. Courses are for information only and
        do not change career match scores.@if ($career) Courses you tick are added to the ones it already has.@endif</p>
    @php
        $startId = $suggestion['course']['id'] ?? null;
        $linked = $career ? $career->courses->pluck('id')->all() : [];
        $submitted = old('title') !== null || old('courses') !== null;
    @endphp
    <div class="mb-3">
        @forelse ($courses as $course)
            <label class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="courses[]" value="{{ $course->id }}"
                    @checked($submitted ? in_array($course->id, old('courses', [])) : (! $career && $startId === $course->id))
                    @disabled(in_array($course->id, $linked))> {{ $course->name }}@if (in_array($course->id, $linked)) (already linked)@endif
            </label>
        @empty
            <span class="text-muted small">No courses yet.</span>
        @endforelse
        @if (! $startId && ! empty($suggestion['course']['name']))
            <div class="form-check mt-1">
                <input type="hidden" name="new_course" value="{{ $suggestion['course']['name'] }}">
                <label class="form-check-label"><input class="form-check-input" type="checkbox" name="add_new_course" value="1"
                    @checked($submitted ? old('add_new_course') : ! $career)> Also add the new course "{{ $suggestion['course']['name'] }}" and link it</label>
            </div>
        @endif
    </div>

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
