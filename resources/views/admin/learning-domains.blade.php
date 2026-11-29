<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Learning Domains | MEMO</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font: 1rem system-ui; color: #252044; background: #f3f2fa; }
        main { max-width: 65rem; margin: 2rem auto; padding: 0 1rem; }
        a { color: #513394; }
        section { background: white; padding: 1.25rem; border-radius: 1rem; margin-block: 1rem; }
        form { display: flex; flex-wrap: wrap; align-items: end; gap: .75rem; }
        label { display: grid; gap: .25rem; }
        input, select, button { font: inherit; padding: .5rem .7rem; border: 1px solid #cbc3dd; border-radius: .5rem; }
        button { cursor: pointer; background: #eee7fc; color: #352467; }
        button[type="submit"] { background: #513394; color: white; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: .7rem; text-align: left; border-bottom: 1px solid #ece8f3; }
        td button { margin-right: .35rem; }
        #feedback { color: #513394; }
    </style>
</head>
<body>
    <main data-api="{{ route('api.admin.learning-domains.index', [], false) }}"
          data-login="{{ route('login', [], false) }}">
        <a href="{{ route('admin.dashboard') }}">← Dashboard</a>
        <h1>Learning Domains</h1>

        <section>
            <h2 id="editor-title">Add domain</h2>

            <form id="editor">
                <label>English name
                    <input name="name" maxlength="100" required>
                </label>
                <label>Arabic name
                    <input name="name_ar" maxlength="100" dir="auto" required>
                </label>
                <label>Skill type
                    <select name="skill_type" required>
                        <option value="">Choose a skill</option>
                        @foreach (['cognitive', 'academic', 'social', 'motor', 'communication'] as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Description
                    <input name="description">
                </label>
                <button type="submit">Save</button>
                <button type="button" id="cancel" hidden>Cancel edit</button>
            </form>
        </section>

        <section>
            <form id="filters">
                <label>Search
                    <input name="search" maxlength="100" placeholder="English or Arabic name">
                </label>
                <label>Skill type
                    <select name="skill_type">
                        <option value="">All skills</option>
                        @foreach (['cognitive', 'academic', 'social', 'motor', 'communication'] as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">Filter</button>
            </form>

            <p id="feedback" role="status"></p>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>English name</th><th>Arabic name</th><th>Skill</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="domains"></tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        const page = document.querySelector('main');
        const editor = document.querySelector('#editor');
        const filters = document.querySelector('#filters');
        const rows = document.querySelector('#domains');
        const feedback = document.querySelector('#feedback');
        const title = document.querySelector('#editor-title');
        const cancel = document.querySelector('#cancel');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        let editingId = null;

        async function api(path = '', method = 'GET', data = null) {
            const headers = { Accept: 'application/json' };
            const options = { method, headers, credentials: 'same-origin' };

            if (method !== 'GET') {
                headers['X-CSRF-TOKEN'] = csrfToken;
            }

            if (data !== null) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
            }

            const response = await fetch(`${page.dataset.api}${path}`, options);

            if (response.status === 401) {
                window.location.assign(page.dataset.login);
                throw new Error('Please sign in again.');
            }

            if (response.status === 204) {
                return null;
            }

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message ?? 'The request failed.');
            }

            return result;
        }

        function resetEditor() {
            editingId = null;
            editor.reset();
            title.textContent = 'Add domain';
            cancel.hidden = true;
        }

        function editDomain(domain) {
            editingId = domain.id;
            title.textContent = 'Edit domain';
            cancel.hidden = false;

            for (const field of ['name', 'name_ar', 'skill_type', 'description']) {
                editor.elements.namedItem(field).value = domain[field] ?? '';
            }

            editor.elements.namedItem('name').focus();
        }

        async function deleteDomain(domain) {
            if (!window.confirm(`Delete "${domain.name}"?`)) {
                return;
            }

            await api(`/${domain.id}`, 'DELETE');

            if (editingId === domain.id) {
                resetEditor();
            }

            await loadDomains();
            feedback.textContent = 'Domain deleted.';
        }

        function addButton(cell, label, action) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.addEventListener('click', action);
            cell.append(button);
        }

        async function loadDomains() {
            const query = new URLSearchParams(new FormData(filters));
            const domains = await api(`?${query}`);
            rows.replaceChildren();

            if (domains.length === 0) {
                const cell = rows.insertRow().insertCell();
                cell.colSpan = 4;
                cell.textContent = 'No domains found.';
                return;
            }

            for (const domain of domains) {
                const row = rows.insertRow();
                row.insertCell().textContent = domain.name;

                const arabicName = row.insertCell();
                arabicName.dir = 'auto';
                arabicName.textContent = domain.name_ar;

                row.insertCell().textContent = domain.skill_type;

                const actions = row.insertCell();
                addButton(actions, 'Edit', () => editDomain(domain));
                addButton(actions, 'Delete', () => {
                    deleteDomain(domain).catch(showError);
                });
            }
        }

        function showError(error) {
            feedback.textContent = error.message;
        }

        editor.addEventListener('submit', async (event) => {
            event.preventDefault();

            const id = editingId;
            const data = Object.fromEntries(new FormData(editor));

            try {
                await api(id === null ? '' : `/${id}`, id === null ? 'POST' : 'PUT', data);
                resetEditor();
                await loadDomains();
                feedback.textContent = 'Domain saved.';
            } catch (error) {
                showError(error);
            }
        });

        filters.addEventListener('submit', (event) => {
            event.preventDefault();
            feedback.textContent = '';
            loadDomains().catch(showError);
        });

        cancel.addEventListener('click', resetEditor);
        loadDomains().catch(showError);
    </script>
</body>
</html>