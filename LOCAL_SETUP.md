# Running Memo locally

The Laravel app lives at the repository root. The React admin app in `memo-admin` imports shared components from `resources/js/admin`.

1. Install PHP dependencies with `composer install`. Copy `.env.example` to `.env` on a fresh checkout only. Configure the database, then run `php artisan key:generate` and `php artisan migrate`.
2. Run `npm ci` and `npm run build` from the root. This prepares the browser score reader and the Memo guide bundle.
3. Start Laravel with `php artisan serve --host=127.0.0.1 --port=8010`.
4. In another terminal run `npm ci --prefix memo-admin`, then `npm run dev --prefix memo-admin`. Open http://localhost:5174/admin/login with an active administrator account. Port 5173 is reserved for Laravel Vite during development.
5. On an existing setup, include localhost:5174 in SANCTUM_STATEFUL_DOMAINS and run `php artisan config:clear`.

Local AI drafts use Ollama with the model configured in MEMO_OLLAMA_MODEL. Voice setup is in scripts/memo-voice.md. Live sessions require LiveKit credentials. Configure Reverb for realtime broadcasting. Keep credentials in the local environment.

On Windows, starting the local Laravel server with `php artisan serve --port=8010` also starts a media watcher when the local LiveKit URL is configured. It checks the local video service every ten seconds and restarts it if needed. The watcher exits when its Laravel server stops. Startup messages are written to `storage/logs/media-watch.log`.

Run `php artisan test`, `node --test tests/*.test.mjs` and `npm run build --prefix memo-admin` to check the application.
