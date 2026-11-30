import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import tailwindcss from '@tailwindcss/vite'

const cibleApi = process.env.CIBLE_API ?? 'http://localhost:8000'

export default defineConfig({
  plugins: [
    vue(),
    vueDevTools(),
    tailwindcss(),
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    // Le site appelle /api/... et Vite transmet à l'API (pas de CORS).
    // /uploads : les affiches envoyées par les gérants sont servies par le backend.
    proxy: {
      '/api': { target: cibleApi },
      '/uploads': { target: cibleApi },
    },
  },
})