@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
<h1 class="h3 mb-3">Audit log</h1>
<div class="card card-body">@include('admin.log-table')</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
