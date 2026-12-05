@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">Login</h1>
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control mb-3" required autofocus>
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" class="form-control mb-3" required>
                    <button class="btn btn-primary w-100">Login</button>
                </form>
                @if ($registration)<p class="mt-3 mb-0 text-center"><a href="{{ route('register') }}">Register as a student</a></p>@endif
                <p class="form-text mt-3 mb-0">Forgot your password? Ask the Admin for a reset link.</p>
            </div>
        </div>
    </div>
</div>
@endsection
