@extends('layouts.app')
@section('title', 'Calibrate Suggestions')
@section('content')
<h1 class="h3">Calibrate Suggestions</h1>
<p class="text-muted">Tell us what you prefer, then we recalculate your career matches.</p>
<form class="card card-body" method="POST" action="{{ route('student.calibrate.save') }}">
    @csrf @method('PUT')
    @foreach (['interests' => ['My interests', $interests], 'work_areas' => ['Preferred career fields', $areas]] as $field => [$label, $options])
        <fieldset class="mb-3"><legend class="h6">{{ $label }}</legend>
            @if ($field === 'work_areas')<div class="form-text mb-1">The kind of work you would like to do, such as Education or Healthcare.</div>@endif
            @foreach ($options as $option)
                <label class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="{{ $field }}[]" value="{{ $option->id }}" @checked(in_array($option->id, old($field, $preference?->$field ?? [])))> {{ $option->name }}
                </label>
            @endforeach
        </fieldset>
    @endforeach
    <h2 class="h6">Priorities (0 = ignore, 5 = very important)</h2>
    @foreach (['skills' => 'My current skills', 'interests' => 'My interests', 'work_area' => 'Preferred career field'] as $key => $label)
        @php $value = old('weight_'.$key, $weights[$key]); @endphp
        <label class="form-label" for="weight_{{ $key }}">{{ $label }}: <strong id="weight_{{ $key }}_value">{{ $value }}</strong></label>
        <input class="form-range mb-2" type="range" min="0" max="5" id="weight_{{ $key }}" name="weight_{{ $key }}" value="{{ $value }}">
    @endforeach
    <div><button class="btn btn-primary">Recalculate matches</button></div>
</form>
@endsection
