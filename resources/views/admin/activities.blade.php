<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Activities | MEMO</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font: 1rem system-ui; color: #252044; background: #f3f2fa; }
        main { max-width: 72rem; margin: 2rem auto; padding: 0 1rem; }
        a { color: #513394; }
        section { margin-block: 1rem; padding: 1.25rem; background: white; border-radius: 1rem; }
        form { display: flex; align-items: end; flex-wrap: wrap; gap: .75rem; }
        label { display: grid; gap: .3rem; }
        input, select, textarea, button {
            padding: .55rem .7rem;
            border: 1px solid #cbc3dd;
            border-radius: .5rem;
            font: inherit;
        }
        button { cursor: pointer; background: #eee7fc; color: #352467; }
        button[type="submit"] { background: #513394; color: white; }
        button:disabled { cursor: wait; opacity: .65; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: .75rem; text-align: left; border-bottom: 1px solid #ece8f3; }
        td button { margin: .15rem; }
    </style>
</head>
<body>
    @php
        $activityTypes = [
            'game' => 'Game',
            'exercise' => 'Exercise',
            'worksheet' => 'Worksheet',
            'video' => 'Video',
            'home_activity' => 'Home activity',
        ];
    @endphp

    <main data-api="{{ route('api.admin.activities.index', [], false) }}"
          data-domains="{{ route('api.admin.learning-domains.index', [], false) }}"
          data-login="{{ route('login', [], false) }}">
        <a href="{{ route('admin.dashboard') }}">← Dashboard</a>
        <h1>Activities</h1>
        <p id="feedback" role="status"></p>

        <section>
            <h2 id="editor-title">Add activity</h2>

            <form id="editor">
                <label>English title
                    <input name="title" maxlength="150" required>
                </label>
                <label>Arabic title
                    <input name="title_ar" maxlength="150" dir="auto" required>
                </label>
                <label>Learning domain
                    <select name="learning_domain_id" required>
                        <option value="">Choose a domain</option>
                    </select>
                </label>
                <label>Type
                    <select name="type" required>
                        @foreach ($activityTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Difficulty
                    <select name="difficulty" required>
                        <option value="easy">Easy</option>
                        <option value="medium">Medium</option>
                        <option value="hard">Hard</option>
                    </select>
                </label>
                <label>Status
                    <select name="is_active">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </label>
                <label>Description
                    <textarea name="description" rows="2"></textarea>
                </label>
                <button type="submit">Save</button>
                <button type="button" id="cancel" hidden>Cancel edit</button>
            </form>
        </section>

        <section>
            <form id="filters">
                <label>Search
                    <input name="search" maxlength="150" placeholder="English or Arabic title">
                </label>
                <label>Type
                    <select name="type">
                        <option value="">All types</option>
                        @foreach ($activityTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Status
                    <select name="is_active">
                        <option value="">All statuses</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </label>
                <button type="submit">Filter</button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>English title</th>
                            <th>Arabic title</th>
                            <th>Domain</th>
                            <th>Type</th>
                            <th>Difficulty</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="activities">
                        <tr><td colspan="7">Loading activities…</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        const page = document.querySelector('main');
        const editor = document.querySelector('#editor');
        const filters = document.querySelector('#filters');
        const rows = document.querySelector('#activities');
        const feedback = document.querySelector('#feedback');
        const editorTitle = document.querySelector('#editor-title');
        const cancel = document.querySelector('#cancel');
        const saveButton = editor.querySelector('[type="submit"]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        let editingId = null;

        async function api(url, method = 'GET', data) {
            const headers = { Accept: 'application/json' };
            const options = { method, headers, credentials: 'same-origin' };

            if (method !== 'GET') {
                headers['X-CSRF-TOKEN'] = csrfToken;
            }

            if (data !== undefined) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
            }

            const response = await fetch(url, options);

            if (response.status === 401) {
                window.location.assign(page.dataset.login);
                throw new Error('Please sign in again.');
            }

            if (response.status === 204) {
                return null;
            }

            const result = await response.json().catch(() => null);

            if (!response.ok) {
                throw new Error(result?.message ?? `Request failed (${response.status}).`);
            }

            return result;
        }

        async function loadDomains() {
            const domains = await api(page.dataset.domains);
            const select = editor.elements.namedItem('learning_domain_id');

            for (const domain of domains) {
                select.add(new Option(domain.name, domain.id));
            }

            if (domains.length === 0) {
                feedback.textContent = 'Add a learning domain before creating activities.';
            }
        }

        function resetEditor() {
            editingId = null;
            editor.reset();
            editorTitle.textContent = 'Add activity';
            cancel.hidden = true;
        }

        function editActivity(activity) {
            editingId = activity.id;
            editorTitle.textContent = 'Edit activity';
            cancel.hidden = false;

            for (const field of ['title', 'title_ar', 'learning_domain_id', 'type', 'difficulty', 'description']) {
                editor.elements.namedItem(field).value = activity[field] ?? '';
            }

            editor.elements.namedItem('is_active').value = activity.is_active ? '1' : '0';
            editor.elements.namedItem('title').focus();
        }

        function addButton(cell, label, action) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.addEventListener('click', action);
            cell.append(button);
        }

        async function deleteActivity(activity) {
            if (!window.confirm(`Delete "${activity.title}"?`)) {
                return;
            }

            await api(`${page.dataset.api}/${activity.id}`, 'DELETE');

            if (editingId === activity.id) {
                resetEditor();
            }

            await loadActivities();
            feedback.textContent = 'Activity deleted.';
        }

        async function loadActivities() {
            const query = new URLSearchParams(new FormData(filters));
            const activities = await api(`${page.dataset.api}?${query}`);
            rows.replaceChildren();

            if (activities.length === 0) {
                const cell = rows.insertRow().insertCell();
                cell.colSpan = 7;
                cell.textContent = 'No activities found.';
                return;
            }

            for (const activity of activities) {
                const row = rows.insertRow();
                row.insertCell().textContent = activity.title;

                const arabicTitle = row.insertCell();
                arabicTitle.dir = 'auto';
                arabicTitle.textContent = activity.title_ar;

                row.insertCell().textContent = activity.learning_domain?.name ?? '—';
                row.insertCell().textContent = activity.type.replaceAll('_', ' ');
                row.insertCell().textContent = activity.difficulty;
                row.insertCell().textContent = activity.is_active ? 'Active' : 'Inactive';

                const actions = row.insertCell();
                addButton(actions, 'Edit', () => editActivity(activity));
                addButton(actions, 'Delete', () => deleteActivity(activity).catch(showError));
            }
        }

        function showError(error) {
            feedback.textContent = error.message;
        }

        editor.addEventListener('submit', async (event) => {
            event.preventDefault();

            const id = editingId;
            const data = Object.fromEntries(new FormData(editor));
            data.is_active = data.is_active === '1';
            saveButton.disabled = true;

            try {
                const url = id === null ? page.dataset.api : `${page.dataset.api}/${id}`;
                await api(url, id === null ? 'POST' : 'PUT', data);
                resetEditor();
                await loadActivities();
                feedback.textContent = 'Activity saved.';
            } catch (error) {
                showError(error);
            } finally {
                saveButton.disabled = false;
            }
        });

        filters.addEventListener('submit', (event) => {
            event.preventDefault();
            feedback.textContent = '';
            loadActivities().catch(showError);
        });

        cancel.addEventListener('click', resetEditor);
        loadDomains().then(loadActivities).catch(showError);
    </script>
</body>
</html>