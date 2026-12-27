@php
    [$icon, $tone] = match (true) {
        str($title)->lower()->contains(['color', 'colour', 'ألوان']) => ['palette', 'rose'],
        str($title)->lower()->contains(['shape', 'pattern', 'شكل', 'أشكال', 'أنماط']) => ['shapes', 'teal'],
        str($title.' '.$domain)->lower()->contains(['math', 'number', 'count', 'أرقام', 'رياضيات', 'عدّ']) => ['math', 'blue'],
        str($title.' '.$domain)->lower()->contains(['reading', 'letters', 'language', 'قراءة', 'حروف', 'لغة']) => ['book', 'rose'],
        str($title.' '.$domain)->lower()->contains(['audio', 'listen', 'auditory', 'سمع', 'صوت']) => ['audio', 'blue'],
        ($external['type'] ?? null) === 'video' => ['video', 'blue'],
        ($external['type'] ?? null) === 'worksheet' => ['worksheet', 'teal'],
        ($external['type'] ?? null) === 'game' => ['game', 'purple'],
        str($title.' '.$domain)->lower()->contains(['memory', 'recall', 'attention', 'ذاكرة', 'انتباه']) => ['brain', 'purple'],
        default => ['shapes', 'teal'],
    };
@endphp
<span class="memo-activity-symbol memo-tone-{{ $tone }}" aria-hidden="true"><img class="memo-3d-icon" src="{{ asset('images/child-fluent/'.$icon.'.png') }}" alt="" width="24" height="24"></span>
