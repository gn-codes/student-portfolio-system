@extends('layouts.app')
@section('title', $student->name)
@section('content')
@isset($preview)
    <div class="alert alert-warning">
        <strong>Preview:</strong> this is what visitors see. Your portfolio is currently <strong>{{ $isPublic ? 'public' : 'private, so nobody else can see it' }}</strong>.
        <a href="{{ route('student.profile') }}">Change visibility</a>
    </div>
@endisset
<div class="card card-body">@include('pdf.portfolio-body')</div>
@endsection
