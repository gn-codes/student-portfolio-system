<!doctype html>
<html><head><meta charset="utf-8"><title>Career development summary</title>@include('pdf.style')</head>
<body>
<h1>Career development summary</h1>
<p>{{ $student->name }} - generated {{ now()->toDateString() }}</p>
<h2>Career goals</h2>
<ul>@forelse ($goals as $g)<li>{{ $g->career->title }}: {{ \App\Models\CareerGoal::STATUSES[$g->status] }}</li>@empty<li>No goals yet</li>@endforelse</ul>
<h2>Top matches</h2>
@forelse ($matches as $m)
    <h3>{{ $m['career']->title }} - {{ $m['score'] }}% ({{ $m['band'] }})</h3>
    <p>Matched: {{ collect($m['matched'])->pluck('name')->implode(', ') ?: 'none' }}<br>
       To improve: {{ collect($m['partial'])->pluck('name')->implode(', ') ?: 'none' }}<br>
       Missing: {{ collect($m['missing'])->pluck('name')->implode(', ') ?: 'none' }}</p>
    <ul>@foreach ($m['suggestions'] as $s)<li>{{ $s }}</li>@endforeach</ul>
@empty
    <ul>@foreach ($missingInfo as $tip)<li>{{ $tip }}</li>@endforeach</ul>
@endforelse
<h2>Development activities</h2>
<ul>@forelse ($activities as $a)<li>{{ $a->title }}: {{ \App\Models\DevelopmentActivity::STATUSES[$a->status] }}</li>@empty<li>None yet</li>@endforelse</ul>
<p><em>Rule-based guidance only. It does not guarantee any job outcome.</em></p>
</body></html>
