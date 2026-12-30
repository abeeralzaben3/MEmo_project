@php
    $symbol = \App\Support\LearningCard::make($title, $external['type'] ?? 'activity', domain: $domain ?? null);
    $tone = ['blue'=>'blue', 'peach'=>'rose', 'mint'=>'teal', 'lavender'=>'purple'][$symbol['tone']];
@endphp
<span class="memo-activity-symbol memo-tone-{{ $tone }}" aria-hidden="true"><img class="memo-3d-icon" src="{{ asset(\App\Support\LearningCard::iconPath($symbol['icon'])) }}" alt="" width="24" height="24"></span>
