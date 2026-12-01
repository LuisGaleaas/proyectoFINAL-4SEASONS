import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Archivos originales de Laravel
                'resources/css/app.css',
                'resources/js/app.js',

                // CSS separado
                'resources/css/admin/estados-financieros.css',

                // JavaScript separado
                'resources/js/admin/alternativas-form.js',
                'resources/js/admin/contables/cuentas.js',
                'resources/js/admin/contables/partidas/create.js',
                'resources/js/admin/contables/partidas/edit.js',
                'resources/js/admin/estados-financieros.js',
                'resources/js/dashboard.js',
                'resources/js/reemplazo.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});