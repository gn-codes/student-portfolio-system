@php
    $month = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('M Y') : null;
    $period = fn ($start, $end, $open = 'Present') => collect([$month($start), $end ? $month($end) : ($start ? $open : null)])->filter()->implode(' - ');
    $contact = collect([
        $resume->show_email ? $student->email : null, $resume->phone, $resume->location, ...$resume->linkList(),
    ])->filter();
    $template = $resume->template ?: 'classic';
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Resume</title>
<style>
    @page { margin: 36px 42px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; line-height: 1.4; color: #222; margin: 0; }
    h1 { font-size: 22px; margin: 0 0 2px; }
    h2 { font-size: 12.5px; margin: 14px 0 6px; padding-bottom: 2px; text-transform: uppercase; letter-spacing: .5px; }
    h3 { font-size: 11px; margin: 8px 0 1px; }
    p { margin: 2px 0; } ul { margin: 2px 0 2px 16px; padding: 0; } li { margin-bottom: 2px; }
    .headline { font-size: 12px; margin: 0 0 4px; } .muted { color: #555; } .contact { color: #444; margin-top: 4px; }
    .row { width: 100%; } .row td { padding: 0; vertical-align: top; } .right { text-align: right; white-space: nowrap; color: #555; }
    @if (! empty($screen)) body { padding: 28px 34px; } @endif
    a { color: inherit; text-decoration: none; overflow-wrap: anywhere; }
    @if ($template === 'classic')
        body { font-family: DejaVu Serif, serif; } h2 { border-bottom: 1px solid #333; }
    @elseif ($template === 'modern')
        h1 { color: #1f4e79; } h2 { color: #1f4e79; border-bottom: 2px solid #1f4e79; }
    @else
        body { font-size: 9.5px; line-height: 1.3; } h1 { font-size: 19px; } h2 { margin-top: 9px; border-bottom: 1px solid #999; }
    @endif
</style></head>
<body>
    <h1>{{ $student->name }}</h1>
    @if ($resume->headline)<p class="headline">{{ $resume->headline }}</p>@endif
    @if ($contact->isNotEmpty())<p class="contact">{{ $contact->implode('  |  ') }}</p>@endif

    @if ($resume->summary)<h2>Summary</h2><p>{{ $resume->summary }}</p>@endif

    @if ($education->isNotEmpty())
        <h2>Education</h2>
        @foreach ($education as $e)
            <table class="row"><tr><td><strong>{{ $e->program }}</strong>, {{ $e->school }}</td><td class="right">{{ $e->start_year }} - {{ $e->end_year ?? 'Present' }}</td></tr></table>
            @if ($e->honors)<p class="muted">{{ $e->honors }}</p>@endif
        @endforeach
    @endif

    @if ($experience->isNotEmpty())
        <h2>Experience</h2>
        @foreach ($experience as $x)
            <table class="row"><tr><td><strong>{{ $x->role }}</strong>, {{ $x->organization }}</td><td class="right">{{ $period($x->start_date, $x->end_date) }}</td></tr></table>
            @if ($x->description)<p>{{ $x->description }}</p>@endif
        @endforeach
    @endif

    @if ($projects->isNotEmpty())
        <h2>Projects</h2>
        @foreach ($projects as $p)
            <table class="row"><tr><td><strong>{{ $p->title }}</strong>@if ($p->role), {{ $p->role }}@endif</td><td class="right">{{ $period($p->start_date, $p->end_date, 'Ongoing') }}</td></tr></table>
            <p>{{ $p->description }}</p>
            @if ($p->technologies)<p class="muted">Technologies: {{ $p->technologies }}</p>@endif
            @if ($p->link)<p class="muted">{{ $p->link }}</p>@endif
        @endforeach
    @endif

    @if ($skills->isNotEmpty())
        <h2>Skills</h2>
        <p>{{ $skills->map(fn ($s) => $s->skill->name.' ('.\App\Models\Skill::LEVELS[$s->proficiency].')')->implode(', ') }}</p>
    @endif

    @if ($achievements->isNotEmpty())
        <h2>Achievements and certificates</h2>
        <ul>
            @foreach ($achievements as $a)
                <li>{{ $a->title }}{{ $a->issuer ? ', '.$a->issuer : '' }}{{ $a->date_awarded ? ' ('.$month($a->date_awarded).')' : '' }}{{ $a->description ? ': '.$a->description : '' }}</li>
            @endforeach
        </ul>
    @endif
</body></html>
