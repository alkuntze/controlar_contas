import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.tsx',
                // Telas Livewire ainda não migradas (saem na troca final para o SPA).
                'resources/css/livewire.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
        react({
            babel: {
                plugins: ['babel-plugin-react-compiler'],
            },
        }),
        tailwindcss(),
        // Só as rotas: as "actions" das classes Livewire (Index.php) conflitam com o index.ts gerado.
        // Reavaliar na troca final, quando os controllers substituírem o Livewire.
        wayfinder({ formVariants: true, actions: false }),
    ],
    esbuild: {
        jsx: 'automatic',
    },
    // O Vite roda dentro do container web; a porta 5174 é publicada no docker-compose
    // (a 5173 é do Controle de Coral). Abrir o sistema em http://127.0.0.1:8091.
    server: {
        host: '0.0.0.0',
        port: 5174,
        strictPort: true,
        hmr: { host: '127.0.0.1' },
        cors: { origin: 'http://127.0.0.1:8091' },
    },
});
