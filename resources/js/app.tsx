import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { ComponentType } from 'react';

const appName = import.meta.env.VITE_APP_NAME || 'Social Project OS';

const pages = import.meta.glob<{ default: ComponentType }>([
    './pages/**/*.tsx',
    './roles/**/*.tsx',
]);

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: async (name) => {
        const path = name.startsWith('roles/')
            ? `./${name}.tsx`
            : `./pages/${name}.tsx`;

        const mod = await resolvePageComponent(path, pages);
        return mod.default;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#144D29',
    },
});

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
