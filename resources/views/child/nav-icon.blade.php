<svg class="child-line-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
    @switch($symbol)
        @case('home')
            <path d="M2 11 12 2l10 9M5 9v12h5v-7h4v7h5V9"/>
            @break
        @case('clipboard')
            <path d="M9 4H5v18h14V4h-4M9 2h6v4H9zM8 13l3 3 5-6"/>
            @break
        @case('book')
            <path d="M12 6Q8 3 2 5v15q6-2 10 1 4-3 10-1V5q-6-2-10 1v15"/>
            @break
        @case('chart')
            <path d="M2 21v-8h5v8zM9.5 21V8h5v13zM17 21V3h5v18z"/>
            @break
        @case('video')
            <rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/>
            @break
        @case('bell')
            <path d="M4 17q2-3 2-8a6 6 0 0 1 12 0q0 5 2 8zM10 20q2 3 4 0M12 2v1"/>
            @break
        @case('caret')
            <path fill="currentColor" d="M6 9h12l-6 6z"/>
            @break
        @case('power')
            <path d="M12 3v9M6.5 6.5a8.5 8.5 0 1 0 11 0"/>
            @break
    @endswitch
</svg>
