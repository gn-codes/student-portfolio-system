@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
<h1 class="h3">Admin Dashboard</h1>
<p>Welcome, {{ auth()->user()->name }}.</p>
<div class="row g-3 mb-3">
    @foreach (['Total students' => $total] + $counts + ['Careers' => $careerCount] as $label => $value)
        <div class="col-6 col-md"><div class="card card-body h-100"><div class="text-muted small">{{ $label }}</div><div class="stat">{{ $value }}</div></div></div>
    @endforeach
</div>
<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card card-body h-100"><h2 class="h5">Students by status</h2>
        <div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'doughnut', 'label' => 'Students', 'labels' => array_keys($counts), 'values' => array_values($counts)]) }}"></canvas></div>
    </div></div>
    <div class="col-lg-6"><div class="card card-body h-100"><h2 class="h5">Most chosen career goals</h2>
        @if ($goals->isEmpty())<p class="text-muted">No goals yet.</p>
        @else<div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'bar', 'label' => 'Students', 'labels' => $goals->keys(), 'values' => $goals->values()]) }}"></canvas></div>@endif
    </div></div>
</div>
<div class="card card-body"><h2 class="h5">Recent activity</h2>@include('admin.log-table')</div>
@endsection
