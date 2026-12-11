{{-- What will be sent, and the consent box. Expects $content, $enough, $action, $button, $hidden (array), $needs. --}}
<section class="card card-body">
    <h2 class="h5">What will be sent to Google</h2>
    <p class="small text-muted">Your account name, email, school, organisations, dates, links and uploaded files are not included.
        Text you typed yourself is included, so check it below and remove anything personal first.</p>
    <pre class="border rounded p-2 small text-wrap-pre">{{ $content }}</pre>

    @if ($enough)
        <form method="POST" action="{{ $action }}">
            @csrf
            @foreach ($hidden ?? [] as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <label class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="consent" value="1" required>
                I am 18 or older and I agree to send the text above to the AI provider (Google). On the free tier Google may use it to
                improve its products, and human reviewers may read it.
            </label>
            <button class="btn btn-primary">{{ $button }}</button>
        </form>
    @else
        <p class="mb-0">{{ $needs }}</p>
    @endif
</section>
