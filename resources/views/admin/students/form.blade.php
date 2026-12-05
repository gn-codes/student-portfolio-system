@extends('layouts.app')
@section('title', $student ? 'Edit student' : 'New student')
@section('content')
<h1 class="h3 mb-3">{{ $student ? 'Edit student' : 'New student' }}</h1>
<form class="card card-body" method="POST" action="{{ $student ? route('admin.students.update', $student->id) : route('admin.students.store') }}">
    @csrf
    @if ($student) @method('PUT') @endif
    <label class="form-label" for="name">Name</label>
    <input class="form-control mb-3" id="name" name="name" value="{{ old('name', $student?->name) }}" required>
    <label class="form-label" for="email">Email</label>
    <input class="form-control mb-3" id="email" type="email" name="email" value="{{ old('email', $student?->email) }}" required>
    @unless ($student)<div class="form-text mb-3">No password needed. You will get a one-time link where the student sets one.</div>@endunless
    <div class="d-flex gap-2"><button class="btn btn-primary">Save</button><a class="btn btn-outline-secondary" href="{{ route('admin.students.index') }}">Back</a></div>
</form>
@endsection
