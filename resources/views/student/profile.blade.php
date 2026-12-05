@extends('layouts.app')
@section('title', 'Profile')
@section('content')
<h1 class="h3 mb-3">Profile and visibility</h1>
<form class="card card-body" method="POST" action="{{ route('student.profile.save') }}">
    @csrf @method('PUT')
    @foreach (['headline' => 'Headline', 'program' => 'Program', 'year_level' => 'Year level', 'expected_graduation' => 'Expected graduation year'] as $name => $label)
        <label class="form-label" for="{{ $name }}">{{ $label }}</label>
        <input class="form-control mb-3" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $profile->$name) }}" type="{{ $name === 'expected_graduation' ? 'number' : 'text' }}">
    @endforeach
    <label class="form-label" for="bio">About me</label>
    <textarea class="form-control mb-3" id="bio" name="bio" rows="4">{{ old('bio', $profile->bio) }}</textarea>
    <label class="form-label" for="visibility">Portfolio visibility</label>
    <select class="form-select mb-2" id="visibility" name="visibility">
        <option value="private" @selected(old('visibility', $profile->visibility) === 'private')>Private (only you)</option>
        <option value="public" @selected(old('visibility', $profile->visibility) === 'public')>Public link (anyone with the link)</option>
    </select>
    <fieldset class="mb-2"><legend class="h6">Profile information to show publicly</legend>
        <div>
        @foreach (['show_about' => 'Headline and about me', 'show_program' => 'Program, year level and graduation year', 'show_academics' => 'Educational background'] as $name => $label)
            <input type="hidden" name="{{ $name }}" value="0">
            <label class="form-check"><input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $profile->$name ?? true))> {{ $label }}</label>
        @endforeach
        </div>
        <div class="form-text">Choose each skill, project and achievement with "Show on public portfolio" when you add or edit it.</div>
    </fieldset>
    <div class="alert alert-info small">
        <strong>Visible through the public link:</strong> your name, plus only the sections and items you allow, including links of public projects and which public skills they demonstrate.<br>
        <strong>Never shown:</strong> your email, uploaded files, skill evidence notes, career preferences, matches, goals and activities.<br>
        Switching back to private disables the link. Do not enter addresses, phone numbers or ID numbers.
    </div>
    @if ($profile->public_token)
        <label class="form-label" for="public-link">Your public link</label>
        <input class="form-control mb-3" id="public-link" readonly value="{{ route('portfolio.public', $profile->public_token) }}">
    @endif
    <div><button class="btn btn-primary">Save profile</button> <a class="btn btn-outline-secondary" href="{{ route('student.preview') }}">Preview public portfolio</a></div>
</form>
@endsection
