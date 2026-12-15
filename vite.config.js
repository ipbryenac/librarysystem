import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Independent 3D scene entries: each is only loaded via @vite()
                // on the pages that use it, so the three.js chunk stays out of
                // every other page's bundle.
                'resources/js/3d/hero.js',
                'resources/js/3d/catalog.js',
                'resources/js/3d/auth-bg.js',
                // Only loaded on the Add/Edit Book forms.
                'resources/js/book-scan.js',
                // Only loaded inside the online reading room.
                'resources/js/reader.js',
            ],
            refresh: true,
        }),
    ],
});
