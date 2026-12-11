<form class="card card-body mb-3 border-primary" method="POST" action="{{ route('admin.careers.suggest') }}">
    @csrf
    <h2 class="h5">Suggest with AI <span class="badge text-bg-primary">AI</span></h2>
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
@unless ($item)
<form class="card card-body mb-3 border-primary" method="POST" action="{{ route('admin.careers.course-ideas.request') }}">
    @csrf
    <h2 class="h5">Start from a course <span class="badge text-bg-primary">AI</span></h2>
    <p class="small text-muted mb-2">Choose or type a course or field of study (any industry). The AI suggests careers that fit it, you pick one or
        type your own, and then review the draft. Only the course name, career titles and skill names are sent to Google. Nothing is saved or published until you approve it.</p>
    <div class="row g-2">
        <div class="col-md-4">
            <select class="form-select" name="course_id" aria-label="Existing course">
                <option value="">Choose a course</option>
                @foreach ($courseOptions ?? [] as $course)<option value="{{ $course->id }}" @selected((string) old('course_id') === (string) $course->id)>{{ $course->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4"><input class="form-control" name="course_name" maxlength="100" value="{{ old('course_name') }}" placeholder="or type a course, e.g. BS Accountancy" aria-label="Course name"></div>
        <div class="col-md-4"><button class="btn btn-outline-primary w-100">Suggest careers for this course</button></div>
    </div>
</form>
@endunless
