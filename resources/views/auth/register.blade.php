@extends('layouts.app')
@section('title', 'Student registration')
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
    <form class="card card-body shadow-sm" method="POST" action="{{ route('register') }}">
        @csrf 
        <h1 class="h4 mb-3">Student registration</h1>
        <label class="form-label" for="name">Name</label>
        <input class="form-control mb-3" id="name" name="name" type="text" value="{{ old('name') }}" required>
        <label class="form-label" for="email">Email</label>
        <input class="form-control mb-3" id="email" name="email" type="email" value="{{ old('email') }}" required>
        <label class="form-label" for="password">New password (8+ characters)</label>
        <input class="form-control mb-3" id="password" name="password" type="password"  required>
        <label class="form-label" for="password_confirmation">Confirm password</label>
        <input class="form-control mb-3" id="password_confirmation" name="password_confirmation" type="password"  required>
        <button class="btn btn-primary">Register</button>
    </form>
</div></div>
@endsection
