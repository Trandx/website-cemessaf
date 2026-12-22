import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js'],
            refresh: true,
        }),
        tailwindcss(),
        // Vue.js : îlots réactifs de l'administration (médiathèque), compilés à l'avance
        // (aucune évaluation de code à l'exécution : compatible avec la CSP stricte).
        vue(),
    ],
    build: {
        // Fichiers minifiés et versionnés (empreinte dans le nom) en production.
        cssMinify: true,
        sourcemap: false,
    },
});
