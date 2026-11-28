import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                // QADI brand typography. 'GE SS' is a licensed Arabic
                // face, is not served by Bunny and is not in the project,
                // so Cairo is the Arabic face the shop actually ships.
                bunny('Archivo', {
                    weights: [100, 300, 400, 500, 600, 700, 900],
                    styles: ['normal', 'italic'],
                }),
                bunny('Dancing Script', {
                    weights: [400, 700],
                }),
                bunny('Cairo', {
                    // The five the storefront actually sets: light
                    // through bold. 200 and 900 were being downloaded
                    // and preloaded for nothing, which pays for the
                    // Arabic subset below twice over.
                    weights: [300, 400, 500, 600, 700],
                    // Without this the plugin's default, `['latin']`,
                    // fetches a Cairo with no Arabic glyphs in it — the
                    // whole Arabic storefront then fell through to
                    // whatever sans the reader's system happens to have.
                    subsets: ['arabic', 'latin'],
                }),
            ],
        }),
        inertia(),
        react({ compiler: true }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
