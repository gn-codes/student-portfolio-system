@extends('layouts.app')
@section('title', $student->name)
@section('content')
<h1 class="h3 mb-3">{{ $student->name }}</h1>
@if (session('reset_link'))
    <div class="alert alert-warning">
        <strong>One-time link (shown only now, expires in 60 minutes):</strong>
        <input class="form-control mt-2" id="reset-link" readonly value="{{ session('reset_link') }}" aria-label="One-time link">
    </div>
@endif
<div class="card card-body">
    <dl class="row mb-3">
        <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $student->email }}</dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ $student->statusLabel() }}</dd>
        <dt class="col-sm-3">Created</dt><dd class="col-sm-9">{{ $student->created_at->toDateString() }}</dd>
    </dl>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary" href="{{ route('admin.students.edit', $student->id) }}">Edit account</a>
        <form method="POST" action="{{ route('admin.students.toggle', $student->id) }}" data-confirm="Change this account's status?">
            @csrf <button class="btn btn-outline-{{ $student->is_active ? 'danger' : 'success' }}">{{ $student->is_active ? 'Deactivate' : 'Activate' }}</button>
        </form>
        <form method="POST" action="{{ route('admin.students.reset', $student->id) }}">@csrf <button class="btn btn-outline-secondary">Create password reset link</button></form>
        <a class="btn btn-link" href="{{ route('admin.students.index') }}">Back</a>
    </div>
</div>
@endsection
