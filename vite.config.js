import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import { VitePWA } from "vite-plugin-pwa";
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css", 
                "resources/js/app.js", 
                "resources/js/csrf-refresh.js",
                "resources/js/pages/gps-devices/index.js",
                "resources/js/pages/gps-devices/sync-preview.js",
                "resources/js/pages/portal-tecnico/installation/create.js"
            ],
            refresh: true,
        }),
        tailwindcss(),
        VitePWA({
            registerType: "autoUpdate",
            injectRegister: 'auto',
            // Cambiar a injectManifest para usar un SW personalizado (Push + Workbox)
            strategies: 'injectManifest',
            srcDir: 'resources/js',
            filename: 'sw.js',
            scope: "/",
            base: "/",
            devOptions: {
                enabled: true,
                type: 'module',
            },
            injectManifest: {
                globDirectory: 'public',
                globPatterns: [
                    'build/assets/*.css',
                    'build/assets/*.js',
                    'pwa-*.png',
                    'favicon.ico'
                ],
                globIgnores: [
                    "**/node_modules/**/*",
                    "sw.js",
                    "workbox-*.js",
                    "**/storage/**/*",
                    "storage/**/*",
                    "**/settings/**/*",
                    "**/archivos_tickets/**/*"
                ],
                modifyURLPrefix: {
                    'build/': '/build/'
                },
            },
            // El manifiesto es ahora dinámico vía Laravel (/manifest.json)
            manifest: false,
        }),
    ],
    server: {
        host: true,
        hmr: {
            host: 'localhost',
        },
    },
    build: {
        chunkSizeWarningLimit: 1600,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        if (id.includes('apexcharts')) {
                            return 'vendor-charts';
                        }
                        if (id.includes('fullcalendar')) {
                            return 'vendor-calendar';
                        }
                        return 'vendor';
                    }
                },
            },
        },
    },
});
