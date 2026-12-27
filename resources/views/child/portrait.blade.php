@if ($child->gender === 'female')
    <svg class="memo-portrait" viewBox="0 640 335 335" aria-hidden="true"><image href="{{ asset('images/memo-faq.png') }}" width="1122" height="1402"/></svg>
@else
    <svg class="memo-portrait" viewBox="512 205 325 325" aria-hidden="true"><image href="{{ asset('images/memo-hero.png') }}" width="1365" height="720"/></svg>
@endif
