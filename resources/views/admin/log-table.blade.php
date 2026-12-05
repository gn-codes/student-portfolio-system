<div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>When (UTC)</th><th>By</th><th>Action</th><th>Details</th></tr></thead>
    <tbody>
    @forelse ($logs as $log)
        <tr><td class="text-nowrap">{{ $log->created_at->format('Y-m-d H:i') }}</td><td>{{ $log->user?->name ?? 'System' }}</td><td>{{ $log->action }}</td><td>{{ $log->description }}</td></tr>
    @empty
        <tr><td colspan="4" class="text-muted">No activity yet.</td></tr>
    @endforelse
    </tbody>
</table></div>
