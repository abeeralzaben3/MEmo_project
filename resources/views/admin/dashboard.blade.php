<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard | MEMO</title>

    <style>
        :root {
            font-family: system-ui, sans-serif;
            color: #252044;
            background: #f3f2fa;
        }

        * { box-sizing: border-box; }
        body, h1, h2, p, dl, dd { margin: 0; }

        .shell {
            display: grid;
            grid-template-columns: 15rem minmax(0, 1fr);
            min-height: 100vh;
        }

        .sidebar {
            position: sticky;
            top: 0;
            display: flex;
            flex-direction: column;
            align-self: start;
            gap: 1.25rem;
            min-height: 100vh;
            padding: 1.5rem 1rem;
            background: #262044;
            color: #fff;
        }

        .brand {
            padding-inline: .5rem;
            color: #ffe182;
            font-size: 1.35rem;
            font-weight: 800;
            text-decoration: none;
        }

        .profile {
            padding: .85rem;
            border: 1px solid #51446c;
            border-radius: .8rem;
            overflow-wrap: anywhere;
        }

        .profile p {
            margin-top: .25rem;
            color: #d5cce9;
            font-size: .8rem;
        }

        .navigation { display: grid; gap: .3rem; }

        .navigation > * {
            padding: .65rem .75rem;
            border-radius: .6rem;
            color: #d5cce9;
            font-size: .9rem;
            text-decoration: none;
        }

        .navigation [aria-current="page"],
        .navigation a:hover {
            background: #493a76;
            color: #fff;
        }

        .navigation [aria-current="page"] { font-weight: 700; }
        .sidebar form { margin-top: auto; }

        .logout-button {
            width: 100%;
            padding: .7rem .9rem;
            border: 0;
            border-radius: .6rem;
            background: #ffe182;
            color: #262044;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .logout-button:disabled { opacity: .65; cursor: wait; }

        main {
            width: min(100%, 84rem);
            margin-inline: auto;
            padding: clamp(1rem, 4vw, 3rem);
        }

        .heading {
            padding: clamp(1.25rem, 4vw, 2.5rem);
            border-radius: 1.15rem;
            background: linear-gradient(115deg, #e2d7fb, #d5f4ec);
        }

        h1 { font-size: clamp(1.5rem, 4vw, 2.5rem); }
        h2 { font-size: 1.1rem; }
        .heading p { margin-top: .4rem; color: #55486e; }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
            margin-block: 1rem;
        }

        .card, .panel {
            padding: 1.25rem;
            border: 1px solid #e7e1f0;
            border-radius: 1rem;
            background: #fff;
        }

        .card { border-top: 4px solid #9b83d4; }
        .card:nth-child(2) { border-top-color: #78c6b5; }
        .card:nth-child(3) { border-top-color: #e9bd50; }
        .card dt, th { color: #615975; }

        .card dd {
            margin-top: .4rem;
            font-size: 2rem;
            font-weight: 800;
        }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            margin-top: .75rem;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: .8rem .5rem;
            border-bottom: 1px solid #eeeaf5;
        }

        th { font-size: .85rem; }
        td:last-child { color: #615975; }
        .error { margin-top: .75rem; color: #9f213b; }

        @media (max-width: 760px) {
            .shell { grid-template-columns: 1fr; }
            .sidebar { position: static; min-height: auto; gap: .75rem; }
            .navigation { display: flex; flex-wrap: wrap; }
            .logout-button { width: auto; }
        }

        @media (max-width: 480px) {
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('admin.dashboard') }}">✦ MEMO</a>

            <div class="profile">
                <strong>{{ auth()->user()->full_name }}</strong>
                <p>{{ auth()->user()->email }}</p>
            </div>

            <nav class="navigation" aria-label="Admin navigation">
                <a href="{{ route('admin.dashboard') }}" aria-current="page">Dashboard</a>
                <span aria-disabled="true">Accounts</span>
                <a href="{{ route('admin.learning-domains') }}">Learning Domains</a>
                <a href="{{ route('admin.activities') }}">Activities</a>
                <span aria-disabled="true">Specialists</span>
                <span aria-disabled="true">Bookings</span>
                <span aria-disabled="true">Subscriptions</span>
            </nav>

            <form id="logout-form" action="{{ url('/logout') }}" method="POST">
                @csrf
                <button class="logout-button" type="submit">Logout</button>
            </form>
        </aside>

        <main id="dashboard"
              data-api-url="{{ route('api.admin.dashboard', [], false) }}"
              data-login-url="{{ route('login', [], false) }}">
            <header class="heading">
                <h1>Admin Dashboard</h1>
                <p>Welcome back, {{ auth()->user()->full_name }}.</p>
            </header>

            <p id="dashboard-error" class="error" role="alert" hidden></p>

            <dl class="stats" aria-label="MEMO statistics">
                <div class="card">
                    <dt>Accounts</dt>
                    <dd id="users-count">…</dd>
                </div>
                <div class="card">
                    <dt>Learning Domains</dt>
                    <dd id="domains-count">…</dd>
                </div>
                <div class="card">
                    <dt>Activities</dt>
                    <dd id="activities-count">…</dd>
                </div>
            </dl>

            <section class="panel" aria-labelledby="recent-heading">
                <h2 id="recent-heading">Recently added activities</h2>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Activity</th>
                                <th scope="col">Date added</th>
                            </tr>
                        </thead>
                        <tbody id="recent-activities">
                            <tr><td colspan="2">Loading activities…</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
        const dashboard = document.querySelector('#dashboard');
        const activityRows = document.querySelector('#recent-activities');
        const errorMessage = document.querySelector('#dashboard-error');
        const logoutForm = document.querySelector('#logout-form');
        const dateFormat = new Intl.DateTimeFormat('en', { dateStyle: 'medium' });

        function showError(message) {
            errorMessage.textContent = message;
            errorMessage.hidden = false;
        }

        function showTableMessage(message) {
            activityRows.replaceChildren();
            const cell = activityRows.insertRow().insertCell();
            cell.colSpan = 2;
            cell.textContent = message;
        }

        async function loadDashboard() {
            try {
                const response = await fetch(dashboard.dataset.apiUrl, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });

                if (response.status === 401) {
                    window.location.assign(dashboard.dataset.loginUrl);
                    return;
                }

                if (!response.ok) {
                    throw new Error(`Dashboard request failed: ${response.status}`);
                }

                const data = await response.json();

                document.querySelector('#users-count').textContent = data.users;
                document.querySelector('#domains-count').textContent = data.learning_domains;
                document.querySelector('#activities-count').textContent = data.activities;

                if (data.recent_activities.length === 0) {
                    showTableMessage('No activities added yet.');
                    return;
                }

                activityRows.replaceChildren();

                for (const activity of data.recent_activities) {
                    const row = activityRows.insertRow();
                    row.insertCell().textContent = activity.title;
                    row.insertCell().textContent = activity.created_at
                        ? dateFormat.format(new Date(activity.created_at))
                        : '—';
                }
            } catch {
                showError('Could not load dashboard data. Refresh to try again.');
                showTableMessage('Activities unavailable.');
            }
        }

        logoutForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            const button = logoutForm.querySelector('button');
            button.disabled = true;
            errorMessage.hidden = true;

            try {
                const response = await fetch(logoutForm.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                    body: new FormData(logoutForm),
                });

                if (!response.ok && response.status !== 401) {
                    throw new Error(`Logout request failed: ${response.status}`);
                }

                window.location.assign(dashboard.dataset.loginUrl);
            } catch {
                showError('Could not log out. Refresh the page and try again.');
                button.disabled = false;
            }
        });

        loadDashboard();
    </script>
</body>
</html>