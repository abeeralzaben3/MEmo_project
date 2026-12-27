<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore how Memo helps children learn through play, with support from families and specialists.">
    <title>Memo | Small steps, big discoveries</title>
    <link rel="stylesheet" href="{{ asset('css/memo-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/landing-enhance.css') }}?v={{ filemtime(public_path('css/landing-enhance.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/memo-navbar.css') }}">
    <script src="{{ asset('js/memo-navbar.js') }}" defer></script>
    <script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/card-feedback.css') }}?v={{ filemtime(public_path('css/card-feedback.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/landing-tour.css') }}?v={{ filemtime(public_path('css/landing-tour.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/memo-scene.css') }}?v={{ filemtime(public_path('css/memo-scene.css')) }}">
</head>
<body class="memo-landing" id="home">

    <a class="memo-skip" href="#memo-main">Skip to content</a>
    <header class="memo-header" data-navbar>
        <div class="memo-shell memo-header__inner">
            <a class="memo-brand" href="#home" aria-label="Memo home">
                Memo<span aria-hidden="true">.</span>
            </a>
            <button class="memo-nav-pill memo-nav-toggle" type="button" data-nav-toggle aria-controls="landing-navbar-links" aria-expanded="false" hidden>Menu</button>
            <nav id="landing-navbar-links" class="memo-nav" aria-label="Main navigation">
                <ul>
                    <li><a href="#home">Home</a></li>
                    <li><a href="#families-specialists">Who it’s for</a></li>
                    <li><a href="#how-memo-works">How it works</a></li>
                    <li><a href="#learning-domains">Activities</a></li>
                    <li><a href="#faq">FAQ</a></li>
                    <li class="tour-menu-login"><button class="tour-link" type="button" data-auth-open="login">Log in</button></li>
                </ul>
            </nav>
            <div class="memo-auth">
                <button class="memo-button memo-button--outline" type="button" data-auth-open="login" aria-haspopup="dialog" aria-controls="memo-auth-dialog">Log in</button>
                <button class="memo-button memo-button--light" type="button" data-auth-open="register" aria-haspopup="dialog" aria-controls="memo-auth-dialog">Get started</button>
            </div>
        </div>
    </header>

    <main id="memo-main" tabindex="-1">
        <section class="memo-hero" aria-labelledby="hero-title">
            <div class="memo-shell memo-hero__grid">
                <div class="memo-hero__copy">
                    <div class="tour-kicker">Personalized learning for every child</div>
                    <h1 id="hero-title">Small steps.<br><em>Big discoveries.</em></h1>
                    <p>Children practice everyday skills through play, with live specialist sessions and progress updates for families.</p>
                    <div class="memo-hero__actions">
                        <button class="memo-button memo-button--primary" type="button" data-auth-open="register" aria-haspopup="dialog" aria-controls="memo-auth-dialog">Create an account</button>
                        <a class="memo-button memo-button--secondary" href="#learning-domains">Try an activity <span aria-hidden="true">↓</span></a>
                    </div>
                </div>
                <div class="memo-hero__art">
                    @include('hero-scene')
                </div>
            </div>
        </section>

        <section class="memo-section memo-shell" id="families-specialists" aria-labelledby="audience-title">
            <h2 id="audience-title">Together, we help children grow.</h2>
            <div class="memo-audience" data-tabs data-audience>
                <div class="memo-tabs memo-tabs--audience" role="tablist" aria-label="Choose your role">
                    <button type="button" role="tab" id="tab-families" aria-controls="panel-families" aria-selected="true">For parents</button>
                    <button type="button" role="tab" id="tab-specialists" aria-controls="panel-specialists" aria-selected="false" tabindex="-1">For specialists</button>
                </div>
                <div class="memo-audience__scene">
                    <div class="memo-audience__copy">
                        <div id="panel-families" role="tabpanel" aria-labelledby="tab-families" tabindex="0">
                            <h3>See each small win.</h3>
                            <p>See what your child practiced today and what to try next.</p>
                            <ul class="tour-perks"><li>Follow daily tasks</li><li>Message a specialist</li><li>Read progress reports</li></ul>
                            <button class="memo-button memo-button--primary" type="button" data-auth-open="register" data-auth-role="parent" aria-haspopup="dialog" aria-controls="memo-auth-dialog">Create a family account</button>
                        </div>
                        <div id="panel-specialists" role="tabpanel" aria-labelledby="tab-specialists" tabindex="0">
                            <h3>Plan play with purpose.</h3>
                            <p>Build a plan around each child’s goals and guide practice in a live session.</p>
                            <ul class="tour-perks"><li>Assign activities</li><li>Run video sessions</li><li>Share reports</li></ul>
                            <button class="memo-button memo-button--primary" type="button" data-auth-open="register" data-auth-role="specialist" aria-haspopup="dialog" aria-controls="memo-auth-dialog">Apply as a specialist</button>
                        </div>
                    </div>
                    @include('landing.motion', ['clips' => [
                        'family' => 'A mother and daughter celebrate progress together.',
                        'specialist' => 'A specialist reviews a learning plan and upcoming sessions.',
                    ]])
                </div>
            </div>
        </section>

        @include('landing.how-memo-works')
        @include('landing.activities')
        @include('landing.questions')
        <section class="memo-cta" aria-labelledby="cta-title">
            <div class="memo-shell">
                <h2 id="cta-title">Ready to learn through play?</h2>
                <p>Create a family account or apply to support learners as a specialist.</p>
                <div class="memo-cta__actions">
                    <button class="memo-button memo-button--light" type="button" data-auth-open="register" aria-haspopup="dialog" aria-controls="memo-auth-dialog">Register</button>
                    <button class="memo-button memo-button--outline" type="button" data-auth-open="login" aria-haspopup="dialog" aria-controls="memo-auth-dialog">Log in</button>
                </div>
            </div>
        </section>
    </main>
    @include('landing.auth-dialog')
</body>
</html>
