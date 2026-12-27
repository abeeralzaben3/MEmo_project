@php
    $paths = match ($icon) {
        'workspace' => '<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18m-11 0v2h4v-2"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.9M16 3.2a4 4 0 0 1 0 7.6"/><circle cx="9" cy="7" r="4"/>',
        'book' => '<path d="M12 21a6 6 0 0 0-4-2H3V4h5a6 6 0 0 1 4 2 6 6 0 0 1 4-2h5v15h-5a6 6 0 0 0-4 2Zm0-15v15"/>',
        'clipboard' => '<rect x="8" y="3" width="8" height="4" rx="1"/><path d="M16 5h3a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h3m0 9 3 3 5-5"/>',
        'video' => '<rect x="3" y="6" width="12" height="12" rx="2"/><path d="m15 10 6-3v10l-6-3"/>',
        'message' => '<path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.5 9 9 0 0 1-3.6-.8L3 21l1.8-5.9a9 9 0 0 1-.8-3.6A8.4 8.4 0 0 1 12.5 3H13a8.4 8.4 0 0 1 8 8Z"/>',
        'report' => '<path d="M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9Zm0 0v7h7M8 16l2-2 2 2 4-3"/>',
        'user' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="10" r="3"/><path d="M6.5 19a6 6 0 0 1 11 0"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/>',
        'settings' => '<path d="M10 2h4l.6 2.6 2 .9 2.4-1.2 2.6 3-1.5 2.3.5 2.1 2 1.5-1.2 3.8-2.8-.1-1.6 1.6.1 2.4-3.8 1.1-1.5-2-2.2-.3-2.1 1.4-3-2.7 1-2.4-.9-2L2 13.5v-4L4.6 9l1-2-1-2 3-2 1.6 1z M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'back' => '<path d="m12 5-7 7 7 7M5 12h14"/>',
        'logout' => '<path d="M10 17l5-5-5-5m5 5H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7"/>',
        'logout' => '<path d="M10 17l5-5-5-5m5 5H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7"/>',
        'external' => '<path d="M13 5h6v6m0-6-9 9m8-1v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.3.9-4.6 4.4 1.1 6.3-5.6-3-5.6 3 1.1-6.3L3 9.6l6.2-.9L12 3Z"/>',
        'sparkles' => '<path d="M10 3l1.8 5.2L17 10l-5.2 1.8L10 17l-1.8-5.2L3 10l5.2-1.8L10 3Zm8 11 1.1 3 2.9 1-2.9 1.1L18 22l-1-2.9-3-1.1 3-1 1-3ZM19 3v4m-2-2h4"/>',
        'edit' => '<path d="m13 6 5 5M4 20l4.5-1 11-11a2 2 0 0 0 0-3l-.5-.5a2 2 0 0 0-3 0l-11 11L4 20Z"/>',
        'send' => '<path d="m22 2-7 20-4-9-9-4 20-7Zm0 0L11 13"/>',
    };
@endphp
<svg class="sp-icon{{ isset($iconClass) ? ' '.$iconClass : '' }}" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths !!}</svg>
