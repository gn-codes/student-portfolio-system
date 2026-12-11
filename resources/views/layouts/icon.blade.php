@php
    $paths = [
        'home' => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 15-5 16 0"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c1-5 13-5 14 0"/><path d="M16 5a3 3 0 0 1 0 6m2 3c2 1 3 3 4 6"/>',
        'book' => '<path d="M4 5c3-1 6 0 8 2 2-2 5-3 8-2v13c-3-1-6 0-8 2-2-2-5-3-8-2z"/><path d="M12 7v13"/>',
        'star' => '<path d="m12 3 2.7 5.8 6.3.7-4.7 4.300 1.3 6.200L12 17l-5.600 3 1.300-6.200L3 9.500l6.300-.7z"/>',
        'folder' => '<path d="M3 6h6l2 3h10v10H3z"/>',
        'award' => '<circle cx="12" cy="9" r="5.500"/><path d="m9 14-2 7 5-3 5 3-2-7"/>',
        'eye' => '<path d="M2 12c4-8 16-8 20 0-4 8-16 8-20 0z"/><circle cx="12" cy="12" r="3"/>',
        'briefcase' => '<rect x="3" y="8" width="18" height="12" rx="2"/><path d="M9 8V4h6v4M3 13h18"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'sliders' => '<path d="M4 7h9m4 0h3M4 17h3m4 0h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'flag' => '<path d="M5 21V4h13l-3 4 3 4H5"/>',
        'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'tag' => '<path d="M3 3h8l10 10-8 8L3 11z"/><circle cx="8" cy="8" r="1.500"/>',
        'list' => '<path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
        'database' => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v12c0 4 16 4 16 0V6M4 12c0 4 16 4 16 0"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.2 10.2 L21.9 10.6 L21.9 13.4 L19.2 13.8 L18.3 15.8 L20.0 18.0 L18.0 20.0 L15.8 18.3 L13.8 19.2 L13.4 21.9 L10.6 21.9 L10.2 19.2 L8.2 18.3 L6.0 20.0 L4.0 18.0 L5.7 15.8 L4.8 13.8 L2.1 13.4 L2.1 10.6 L4.8 10.2 L5.7 8.2 L4.0 6.0 L6.0 4.0 L8.2 5.7 L10.2 4.8 L10.6 2.1 L13.4 2.1 L13.8 4.8 L15.8 5.7 L18.0 4.0 L20.0 6.0 L18.3 8.2z"/>',
        'message' => '<path d="M4 4h16v12H10l-5 4v-4H4z"/><path d="M8 9h8M8 12h5"/>',
        'file' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>',
        'check' => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="m8 12 3 3 5-6"/>',
        'bulb' => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.500 10.900c.7.600 1 1.300 1 2.100h5c0-.8.3-1.500 1-2.100A6 6 0 0 0 12 3z"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
    ];
@endphp
<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] !!}</svg>
