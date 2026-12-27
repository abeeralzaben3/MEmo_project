import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input:  [
    'resources/css/app.css',
    'resources/js/app.js',
    'resources/js/memo-realtime.js',
    'resources/js/child-navbar.js',
    'resources/js/learning-cards.js',
    'resources/js/reports.js',
    'resources/js/child-progress.js',
    'resources/js/admin/DashboardPage.jsx',
    'resources/js/admin/Accounts.jsx',
    'resources/js/admin/Specialists.jsx',
    'resources/css/style.css',
    'resources/js/script.js',
],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
