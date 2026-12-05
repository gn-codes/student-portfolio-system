@extends('layouts.app')
@section('title', 'Students')
@section('content')
<div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Student accounts</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('admin.students.export') }}">Export CSV</a>
        <a class="btn btn-primary" href="{{ route('admin.students.create') }}">New student</a>
    </div>
</div>
<form class="row g-2 mb-3">
    <div class="col-md-6"><input class="form-control" name="q" value="{{ $search }}" placeholder="Search name or email"></div>
    <div class="col-md-3"><select class="form-select" name="status" aria-label="Status">
        @foreach (['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive', 'pending' => 'Pending approval'] as $value => $label)
            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
        @endforeach
    </select></div>
    <div class="col-md-3"><button class="btn btn-secondary w-100">Search</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Name</th><th>Email</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse ($students as $student)
        <tr><td>{{ $student->name }}</td><td>{{ $student->email }}</td><td>{{ $student->statusLabel() }}</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.students.show', $student->id) }}">View</a></td></tr>
    @empty
        <tr><td colspan="4" class="text-center text-muted py-4">No students found.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-3">{{ $students->links() }}</div>
@endsection
