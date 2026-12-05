@extends('layouts.app')
@section('title', 'System settings')
@section('content')
<h1 class="h3 mb-3">System settings</h1>
<form class="card card-body" method="POST" action="{{ route('admin.settings.save') }}">
    @csrf @method('PUT')
    <label class="form-label" for="self_registration">Student self-registration</label>
    <select class="form-select mb-2" id="self_registration" name="self_registration">
        <option value="0" @selected(! $registration)>Disabled</option>
        <option value="1" @selected($registration)>Enabled (Admin approval required)</option>
    </select>
    <div class="form-text mb-3">New registrations stay inactive until you activate them. They can never register as Admin.</div>
    <div><button class="btn btn-primary">Save</button></div>
</form>

<form class="card card-body mt-3" method="POST" action="{{ route('admin.settings.rules') }}">
    @csrf @method('PUT')
    <h2 class="h5">Career matching rules</h2>
    <p class="form-text">Changes apply to all students right away. Skill levels and required or preferred skills are set per career under Careers.</p>
    <div class="row g-3 mb-3">
        @foreach (['required_weight' => 'Weight of a required skill (1-10)', 'preferred_weight' => 'Weight of a preferred skill (not above required)',
            'band_strong' => 'Strong match from (%)', 'band_moderate' => 'Moderate match from (%)', 'band_developing' => 'Developing match from (%)'] as $name => $label)
            <div class="col-md-4"><label class="form-label" for="{{ $name }}">{{ $label }}</label>
                <input class="form-control" type="number" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $rules[$name]) }}" required></div>
        @endforeach
    </div>
    <div><button class="btn btn-primary">Save rules</button></div>
</form>
@endsection
