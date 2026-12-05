@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">{{ $title }}</h1>
    <a class="btn btn-primary" href="{{ route($route.'.create') }}">Add new</a>
</div>
<div class="card"><div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead><tr>@foreach ($columns as $label => $column)<th>{{ $label }}</th>@endforeach<th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($items as $item)
            <tr>
                @foreach ($columns as $column)<td>{{ $column($item) }}</td>@endforeach
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route($route.'.edit', $item->id) }}">Edit</a>
                    <form class="d-inline" method="POST" action="{{ route($route.'.destroy', $item->id) }}" data-confirm="Delete this record?">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) + 1 }}" class="text-center text-muted py-4">Nothing here yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
