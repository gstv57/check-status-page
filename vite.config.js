import {
    defineConfig
} from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from "@tailwindcss/vite";

const vitePort = Number(process.env.VITE_PORT ?? 5173);
const hmrHost = process.env.VITE_HMR_HOST;
const hmrPort = Number(process.env.VITE_HMR_PORT ?? process.env.VITE_PORT ?? 5173);
const devServerOrigin = hmrHost ? `http://${hmrHost}:${hmrPort}` : undefined;

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: process.env.VITE_HOST,
        port: vitePort,
        strictPort: true,
        cors: true,
        origin: devServerOrigin,
        hmr: hmrHost ? {
            host: hmrHost,
            port: hmrPort,
        } : undefined,
        watch: {
            usePolling: process.env.VITE_USE_POLLING === 'true',
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
