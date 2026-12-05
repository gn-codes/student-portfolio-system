<div class="card card-body">
    <h2 class="h5">Skill requirements</h2>
    @forelse ($item->skills as $skill)
        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
            <span>{{ $skill->name }}: level {{ $skill->pivot->required_level }}
                <span class="badge text-bg-{{ $skill->pivot->is_required ? 'primary' : 'secondary' }}">{{ $skill->pivot->is_required ? 'Required' : 'Preferred' }}</span></span>
            <form method="POST" action="{{ route('admin.careers.skills.remove', [$item->id, $skill->id]) }}">
                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button>
            </form>
        </div>
    @empty
        <p class="text-muted">No skills yet. Add at least one so students can be matched.</p>
    @endforelse
    <form class="row g-2 mt-2" method="POST" action="{{ route('admin.careers.skills.add', $item->id) }}">
        @csrf
        <div class="col-md-5"><select class="form-select" name="skill_id" aria-label="Skill">
            @foreach ($skills as $skill)<option value="{{ $skill->id }}">{{ $skill->name }}</option>@endforeach
        </select></div>
        <div class="col-md-3"><select class="form-select" name="required_level" aria-label="Level">
            @foreach (\App\Models\Skill::LEVELS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        </select></div>
        <div class="col-md-2"><select class="form-select" name="is_required" aria-label="Importance"><option value="1">Required</option><option value="0">Preferred</option></select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Add / update</button></div>
    </form>
</div>
