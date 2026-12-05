@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<div class="row justify-content-center"><div class="col-lg-8 col-xl-6">
    <h1 class="h3 mb-3">Settings</h1>

    <section class="card card-body mb-3">
        <h2 class="h5">Account</h2>
        <dl class="row mb-0">
            <dt class="col-sm-3">Name</dt><dd class="col-sm-9">{{ $user->name }}</dd>
            <dt class="col-sm-3">Email</dt><dd class="col-sm-9 text-break">{{ $user->email }}</dd>
            <dt class="col-sm-3">Role</dt><dd class="col-sm-9 mb-0">{{ $user->isStudent() ? 'Student' : 'Admin' }}</dd>
        </dl>
    </section>

    <section class="card card-body mb-3">
        <fieldset>
            <legend class="h5">Theme</legend>
            @foreach (['light' => 'Light', 'dark' => 'Dark', 'system' => 'Same as device'] as $value => $label)
                <label class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="theme" value="{{ $value }}"> {{ $label }}
                </label>
            @endforeach
        </fieldset>
        <div class="form-text">Applies right away and is remembered in this browser.</div>
    </section>

    <form class="card card-body mb-3" method="POST" action="{{ route('password.change') }}">
        @csrf @method('PUT')
        <h2 class="h5">Change password</h2>
        <label class="form-label" for="current_password">Current password</label>
        <input class="form-control mb-3" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        <label class="form-label" for="password">New password (8+ characters)</label>
        <input class="form-control mb-3" id="password" name="password" type="password" autocomplete="new-password" required>
        <label class="form-label" for="password_confirmation">Confirm password</label>
        <input class="form-control mb-3" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <div><button class="btn btn-primary">Change password</button></div>
    </form>

    <section class="card card-body">
        <h2 class="h5">Log out</h2>
        <p class="text-muted">End your session on this device.</p>
        <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-outline-danger">Log out</button></form>
    </section>
</div></div>
@endsection
