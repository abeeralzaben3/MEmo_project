@php
    // Silhouettes use the native coordinates of each illustration.
    [$outline, $back, $pivot] = match ($scene) {
        'todo' => ['M116 260 C97 251 112 226 128 234 Q142 244 132 255 L134 266 Q162 261 170 274 Q218 275 227 311 Q238 334 225 344 Q218 367 196 378 L222 377 Q222 366 233 364 Q233 348 243 354 L244 364 Q260 364 253 386 L238 393 Q217 406 200 408 Q199 462 152 455 L125 438 Q100 449 94 433 Q97 409 129 394 Q95 394 77 380 Q45 383 43 355 Q40 321 70 320 Q72 299 94 288 Q96 275 120 269Z', '#edd8fa', '150px 370px'],
        'session' => ['M354 489 L395 474 L417 469 Q464 439 488 450 Q503 454 509 476 Q506 485 495 481 Q495 491 481 487 Q478 497 467 489 L439 495 L429 501 Q427 517 399 531 L368 547 L338 522Z M470 484 L534 482 L535 524 Q531 531 470 528Z', '#eadbfa', '351px 511px'],
        'report' => ['M343 534 L387 486 Q426 441 494 421 Q512 418 501 433 L468 448 Q493 460 477 482 Q475 502 451 497 L425 513 Q424 535 384 565Z', '#e2baa8', '362px 533px'],
        'companion' => ['M990 549 Q971 550 951 530 Q923 510 936 497 L946 497 Q929 472 952 470 L961 476 Q955 450 977 460 L997 485 Q998 462 1015 470 L1023 509 Q1064 543 1107 548 Q1084 566 1074 598 Q1013 589 990 549Z', '#ecd4fc', '1085px 569px'],
    };
@endphp
<svg class="step-art step-{{ $scene }}" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $alt }}" style="--joint:{{ $pivot }}">
    <defs>
        <image id="art-{{ $scene }}" href="{{ asset('images/how-'.$scene.'.png') }}" width="{{ $width }}" height="{{ $height }}"/>
        <path id="part-{{ $scene }}" d="{{ $outline }}"/>
        <clipPath id="cut-{{ $scene }}"><use href="#part-{{ $scene }}"/></clipPath>
        <mask id="rest-{{ $scene }}" maskUnits="userSpaceOnUse" x="0" y="0" width="{{ $width }}" height="{{ $height }}">
            <rect width="100%" height="100%" fill="white"/>
            <use href="#part-{{ $scene }}" fill="black" stroke="black" stroke-width="1.5"/>
        </mask>
    </defs>
    <use href="#part-{{ $scene }}" fill="{{ $back }}" stroke="{{ $back }}" stroke-width="4"/>
    @if ($scene === 'session')
        <path d="M330 467H412V521L368 552H330Z" fill="#c584db"/>
        <path d="M470 526H534V545H470Z" fill="#edb855"/>
    @elseif ($scene === 'report')
        <path d="M349 479L416 499L437 569H332Z" fill="#9f4aa8"/>
        <path d="M466 410L486 410L461 518H440Z" fill="#78408a"/>
        <path d="M484 410L518 410V511H462Z" fill="#f7eaff"/>
    @endif
    <use href="#art-{{ $scene }}" mask="url(#rest-{{ $scene }})"/>
    <g class="step-action"><g clip-path="url(#cut-{{ $scene }})"><use href="#art-{{ $scene }}"/></g></g>
    @if ($scene === 'todo')
        <path class="step-check" d="M484 312l6 6 11-13" fill="none" stroke="#58ad32" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" pathLength="1"/>
    @elseif ($scene === 'session')
        <g class="step-shine" fill="none" stroke="#ffba36" stroke-linecap="round" stroke-width="6"><path d="M512 431l5-12m11 25 13-9m-5 24 14-1"/></g>
    @elseif ($scene === 'report')
        <path class="step-shine" fill="#ffc128" d="M709 286l4 9 10 2-8 7 1 10-9-6-9 4 3-10-6-8 10 1Z"/>
    @else
        <path class="step-shine" fill="none" stroke="#ffbe30" stroke-width="11" stroke-linejoin="round" d="M852 164L928 304H776Z"/>
    @endif
</svg>
