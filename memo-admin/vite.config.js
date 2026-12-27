import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';
import react from '@vitejs/plugin-react';

const adminComponents = fileURLToPath(new URL('../resources/js/admin', import.meta.url));

export default defineConfig({
  plugins: [react()],

  resolve: {
    alias: { '@memo-admin': adminComponents },
    dedupe: ['react', 'react-dom', 'axios'],
  },
  server: {
    port: 5174,
    strictPort: true,
    fs: { allow: ['.', adminComponents] },
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8010',
        changeOrigin: true,
      },
      '/sanctum': {
        target: 'http://127.0.0.1:8010',
        changeOrigin: true,
      },
      '/login': {
        target: 'http://127.0.0.1:8010',
        changeOrigin: true,
      },
      '/logout': {
        target: 'http://127.0.0.1:8010',
        changeOrigin: true,
      },
    },
  },
});