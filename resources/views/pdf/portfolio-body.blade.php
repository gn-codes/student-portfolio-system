<h1>{{ $student->name }}</h1>
@if ($profile?->headline)<p><strong>{{ $profile->headline }}</strong></p>@endif
<p>{{ collect([$profile?->program, $profile?->year_level, $profile?->expected_graduation ? 'Graduating '.$profile->expected_graduation : null])->filter()->implode(' | ') }}</p>
@if ($profile?->bio)<p>{{ $profile->bio }}</p>@endif

@if ($showAcademics)
<h2>Educational background</h2>
<ul>@forelse ($academics as $a)<li>{{ $a->program }}, {{ $a->school }} ({{ $a->start_year }} - {{ $a->end_year ?? 'present' }}){{ $a->honors ? ' - '.$a->honors : '' }}</li>@empty<li>None listed</li>@endforelse</ul>
@endif

<h2>Skills</h2>
<ul>@forelse ($skills as $s)<li>{{ $s->skill->name }}: {{ \App\Models\Skill::LEVELS[$s->proficiency] }}{{ $s->projects->isNotEmpty() ? ' (shown in: '.$s->projects->pluck('title')->implode(', ').')' : '' }}</li>@empty<li>None listed</li>@endforelse</ul>

<h2>Projects</h2>
@forelse ($projects as $p)
    <h3>{{ $p->title }}</h3>
    <p>{{ $p->description }}<br>
        @if ($p->role)Role: {{ $p->role }}<br>@endif
        @if ($p->skills->isNotEmpty())Skills demonstrated: {{ $p->skills->pluck('skill.name')->implode(', ') }}<br>@endif
        @if ($p->technologies)Technologies: {{ $p->technologies }}<br>@endif
        @if ($p->start_date){{ $p->start_date }} - {{ $p->end_date ?? 'ongoing' }}<br>@endif
        @if ($p->link)<a href="{{ $p->link }}" rel="noopener noreferrer nofollow">{{ $p->link }}</a>@endif</p>
@empty<p>None listed</p>@endforelse

<h2>Achievements, certificates and activities</h2>
<ul>@forelse ($achievements as $a)<li>{{ \App\Models\Achievement::TYPES[$a->type] }}: {{ $a->title }}{{ $a->issuer ? ', '.$a->issuer : '' }}{{ $a->date_awarded ? ' ('.$a->date_awarded.')' : '' }}{{ $a->description ? ' - '.$a->description : '' }}</li>@empty<li>None listed</li>@endforelse</ul>
