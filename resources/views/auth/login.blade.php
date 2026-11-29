<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Security-Policy" content="form-action 'self'">

    <title>Admin Login | MEMO</title>

    @vite(['resources/css/style.css', 'resources/js/script.js'])
</head>
<body class="login">
    <header>
        <a class="brand" href="{{ url('/memo-frontend/welcome.html') }}">✦ MEMO</a>
    </header>

    <main class="layout">
        <section aria-labelledby="title">
            <h1 id="title">Admin sign in</h1>
            <p>Sign in with your admin email address.</p>

            <form id="admin-login-form" method="POST" action="{{ route('login.submit') }}">
                @csrf

                <div class="server-errors" role="alert" hidden></div>

                <label for="email">Email address</label>
                <input id="email" name="email" type="email"
                    autocomplete="username" maxlength="150" required>

                <label for="password">Password</label>
                <div class="password">
                    <input id="password" name="password" type="password"
                        autocomplete="current-password" required>

                    <button type="button" data-toggle="password"
                        aria-controls="password" aria-pressed="false"
                        aria-label="Show password" hidden>Show</button>
                </div>

                <button class="primary" type="submit">Login</button>
            </form>
        </section>

        <div class="art" aria-hidden="true">
    <img src="{{ asset('images/memo-elephant.png') }}" alt="">
</div>
    </main>
</body>
</html>