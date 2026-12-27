<svg class="memo-hero__scene" viewBox="110 24 1080 690" width="1080" height="690"
     role="img" aria-label="A child places a yellow block on a tower as his mother and specialist watch.">
    <defs>
        <image id="memo-illustration" href="{{ asset('images/memo-hero.png') }}" width="1365" height="720"/>
        <path id="memo-sleeve" d="M566 451 C541 450 507 462 507 501 C507 539 551 553 578 529 L582 516 585 502 Q596 506 592 491 Q608 494 607 475 Q616 481 623 472 L633 474 Q634 465 622 461 Q609 435 578 449Z"/>
        <path id="memo-face" d="M591 418 Q563 406 577 404 C544 402 546 367 554 357 Q530 337 556 317 Q550 279 575 279 Q575 258 601 254 Q614 224 656 238 Q679 211 714 237 Q744 229 752 264 Q817 268 797 324 Q826 339 802 354 Q803 378 777 399 Q778 443 741 438 Q712 468 650 456 Q614 445 591 418Z"/>
        <clipPath id="memo-hand-cut"><use href="#memo-sleeve"/></clipPath>
        <clipPath id="memo-head-cut"><use href="#memo-face"/></clipPath>
        <mask id="memo-still" maskUnits="userSpaceOnUse" x="0" y="0" width="1365" height="720">
            <rect width="1365" height="720" fill="white"/>
            <g fill="black" stroke="black" stroke-width="4">
                <use href="#memo-face"/>
                <use href="#memo-sleeve"/>
                <path d="M575 472 L615 458 667 486 653 533 610 533 572 519Z"/>
            </g>
        </mask>
        <linearGradient id="memo-knit" x2=".35" y2="1">
            <stop stop-color="#b653ae"/><stop offset="1" stop-color="#65205e"/>
        </linearGradient>
        <linearGradient id="memo-yellow" x2=".2" y2="1">
            <stop stop-color="#ffe78b"/><stop offset="1" stop-color="#ffca48"/>
        </linearGradient>
        <radialGradient id="memo-flash">
            <stop stop-color="#fff9c2"/><stop offset="1" stop-color="#ffcf4e" stop-opacity="0"/>
        </radialGradient>
    </defs>
    {{-- Backing behind the moving head, shoulder and hand. --}}
    <path fill="#eed9fc" d="M499 210H830V550H499Z"/>
    <path fill="#dbc1d6" d="M499 431L542 557H499Z"/>
    <path fill="url(#memo-knit)" d="M552 460Q600 414 660 452L730 468V566H552Z"/>
    <use href="#memo-illustration" mask="url(#memo-still)"/>
    <g class="memo-nod"><g clip-path="url(#memo-head-cut)"><use href="#memo-illustration"/></g></g>
    <g class="memo-arm">
        <path fill="url(#memo-knit)" d="M532 468 Q566 444 604 474 L630 510 Q608 534 558 528Z"/>
    </g>
    <g class="memo-cube">
        <g transform="rotate(16 620 504)">
            <rect x="582" y="478" width="76" height="51" rx="5" fill="url(#memo-yellow)" stroke="#f8bd43"/>
            <path d="M587 478H602V529H587Q582 529 582 524V483Q582 478 587 478" fill="#e69c29" opacity=".53"/>
            <path d="M585 480H654" stroke="#fff0a5" stroke-width="2" stroke-linecap="round"/>
        </g>
    </g>
    <g class="memo-arm"><g clip-path="url(#memo-hand-cut)"><use href="#memo-illustration"/></g></g>
    <g class="memo-success" opacity="0">
        <circle cx="936" cy="165" r="84" fill="url(#memo-flash)"/>
        <path fill="#ffcf45" d="M1000 119q2 16 14 17-12 2-14 17-2-15-14-17 12-1 14-17"/>
    </g>
</svg>
