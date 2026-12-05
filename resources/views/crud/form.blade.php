@extends('layouts.app')
@section('title', $title)
@section('content')
<h1 class="h3 mb-3">{{ $title }}</h1>
@isset($top) @include($top) @endisset
<form class="card card-body mb-3" method="POST" enctype="multipart/form-data"
      action="{{ $item ? route($route.'.update', $item->id) : route($route.'.store') }}">
    @csrf
    @if ($item) @method('PUT') @endif
    @foreach ($fields as $name => $field)
        @php
            $current = $field['type'] === 'multi'
                ? old($name, $item ? $item->{$name}->pluck('id')->all() : [])
                : old($name, $field['type'] === 'file' ? null : ($item ? $item->getAttributes()[$name] ?? null : $field['default'] ?? null));
        @endphp
        <div class="mb-3">
            <label class="form-label" for="{{ $name }}">{{ $field['label'] }}</label>
            @if ($field['type'] === 'textarea')
                <textarea class="form-control" id="{{ $name }}" name="{{ $name }}" rows="4">{{ $current }}</textarea>
            @elseif ($field['type'] === 'select')
                <select class="form-select" id="{{ $name }}" name="{{ $name }}">
                    <option value="">Select...</option>
                    @foreach ($field['options'] as $value => $label)
                        <option value="{{ $value }}" @selected($current !== null && (string) $current === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            @elseif ($field['type'] === 'multi')
                <div id="{{ $name }}">
                    @foreach ($field['options'] as $value => $label)
                        <label class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array($value, $current))> {{ $label }}
                        </label>
                    @endforeach
                </div>
            @else
                <input class="form-control" id="{{ $name }}" name="{{ $name }}" type="{{ $field['type'] }}" value="{{ $current }}">
            @endif
            @if ($field['type'] === 'file' && $item?->file_name)<div class="form-text">Current file: {{ $item->file_name }}</div>@endif
            @isset($field['help'])<div class="form-text">{{ $field['help'] }}</div>@endisset
        </div>
    @endforeach
    <div class="d-flex gap-2">
        <button class="btn btn-primary">Save</button>
        <a class="btn btn-outline-secondary" href="{{ route($route.'.index') }}">Back</a>
    </div>
</form>
@isset($extra) @include($extra) @endisset
@endsection
