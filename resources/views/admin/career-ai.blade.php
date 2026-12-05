<form class="card card-body mb-3 border-primary" method="POST" action="{{ route('admin.careers.suggest') }}">
    @csrf
    <h2 class="h5">Suggest with AI <span class="badge text-bg-primary">Gemini</span></h2>
    <p class="small text-muted mb-2">Drafts a description and skill requirements for you to review. Nothing is saved until you approve it.
        Only the career title and skill catalogue names are sent to Google, so do not type personal information.</p>
    <div class="row g-2">
        @if ($item)
            <input type="hidden" name="career_id" value="{{ $item->id }}">
        @else
            <div class="col-md-8"><input class="form-control" name="ai_title" maxlength="150" required
                value="{{ old('ai_title') }}" placeholder="Career title, e.g. Accounting Associate" aria-label="Career title for AI suggestion"></div>
        @endif
        <div class="col-md-4"><button class="btn btn-outline-primary w-100">{{ $item ? 'Suggest skills for this career' : 'Suggest with AI' }}</button></div>
    </div>
</form>
