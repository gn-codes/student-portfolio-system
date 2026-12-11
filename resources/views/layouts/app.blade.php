<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Student Portfolio</title>
    <script src="{{ asset('js/theme.js') }}"></script>
    <link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
@php
    $user = auth()->user();
    // Heading => [label => [route name, icon]]. An empty heading has no title.
    $menu = ! $user ? [] : ($user->isStudent() ? [
        '' => ['Dashboard' => ['student.dashboard', 'home'], 'Profile' => ['student.profile', 'user']],
        'My portfolio' => [
            'Education' => ['student.academics.index', 'book'], 'Skills' => ['student.skills.index', 'star'],
            'Projects' => ['student.projects.index', 'folder'], 'Achievements' => ['student.achievements.index', 'award'],
            'Experience' => ['student.experience.index', 'briefcase'], 'Preview' => ['student.preview', 'eye'],
            'Resume' => ['student.resume', 'file'],
        ],
        'Career' => [
            'Careers' => ['student.careers', 'briefcase'], 'Matches' => ['student.matches', 'target'],
            'Calibrate' => ['student.calibrate', 'sliders'], 'Goals' => ['student.goals.index', 'flag'],
            'Activities' => ['student.activities.index', 'activity'],
        ],
    ] : [
        '' => ['Dashboard' => ['admin.dashboard', 'home'], 'Students' => ['admin.students.index', 'users']],
        'Catalogue' => [
            'Careers' => ['admin.careers.index', 'briefcase'], 'Skills' => ['admin.skills.index', 'star'],
            'Options' => ['admin.categories.index', 'tag'],
        ],
        'System' => ['Audit log' => ['admin.logs', 'list'], 'System settings' => ['admin.settings', 'database']],
    ]);
    if ($user?->isStudent() && \App\Services\GeminiClient::enabled()) {
        $menu['My portfolio']['AI Feedback'] = ['student.feedback', 'message'];
        $menu['My portfolio']['AI Resume Review'] = ['student.review', 'check'];
        $menu['Career']['Learning Advisor'] = ['student.learning', 'bulb'];
    }
    if ($user) {
        $menu['Account'] = ['Settings' => ['account', 'gear']];
    }
@endphp
<header class="topbar">
    @auth
        <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu">@include('layouts.icon', ['name' => 'menu'])</button>
        <button class="btn btn-icon d-none d-lg-inline-flex" type="button" data-sidebar-toggle aria-label="Collapse or expand menu">@include('layouts.icon', ['name' => 'menu'])</button>
    @endauth
    <a class="brand" href="{{ $user ? route($user->homeRoute()) : route('login') }}">Student Portfolio</a>
</header>
<div class="shell">
    @auth
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Main menu">
            <div class="offcanvas-header d-lg-none">
                <span class="fw-semibold">Student Portfolio</span>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close menu"></button>
            </div>
            <nav class="sidebar-nav">
                @foreach ($menu as $heading => $links)
                    <div class="sidebar-group">
                        @if ($heading !== '')<div class="sidebar-heading">{{ $heading }}</div>@endif
                        @foreach ($links as $label => [$name, $icon])
                            @php $active = request()->routeIs(str_replace('.index', '', $name).'*'); @endphp
                            <a class="sidebar-link {{ $active ? 'active' : '' }}" href="{{ route($name) }}" title="{{ $label }}" @if ($active) aria-current="page" @endif>
                                @include('layouts.icon', ['name' => $icon])<span>{{ $label }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>
        </aside>
    @endauth
    <main class="content">
        <div class="container py-4">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            @if ($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
