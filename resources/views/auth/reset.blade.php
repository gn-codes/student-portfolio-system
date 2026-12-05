@extends('layouts.app')
@section('title', 'Set your password')
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
    <form class="card card-body shadow-sm" method="POST" action="{{ route('password.update') }}">
        @csrf 
        <h1 class="h4 mb-3">Set your password</h1>
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="form-label" for="email">Email</label>
        <input class="form-control mb-3" id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
        <label class="form-label" for="password">New password (8+ characters)</label>
        <input class="form-control mb-3" id="password" name="password" type="password"  required>
        <label class="form-label" for="password_confirmation">Confirm password</label>
        <input class="form-control mb-3" id="password_confirmation" name="password_confirmation" type="password"  required>
        <button class="btn btn-primary">Save password</button>
    </form>
</div></div>
@endsection
