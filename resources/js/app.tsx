import { createInertiaApp } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { appStarten } from '@/lib/app';
import { spracheLaden } from '@/lib/sprache';

const appName = import.meta.env.VITE_APP_NAME || 'EduKSX-Portal';

const pages = import.meta.glob('./pages/**/*.tsx');

/** Nonce der Content Security Policy, steht am ersten Skript der Seite. */
function cspNonce(): string | undefined {
    return (
        document.querySelector<HTMLScriptElement>('script[nonce]')?.nonce ||
        undefined
    );
}

await spracheLaden();
appStarten();

void createInertiaApp({
    resolve: async (name: string) => {
        const loader = pages[`./pages/${name}.tsx`];
        if (!loader) {
            throw new Error(`Seite fehlt: ${name}`);
        }
        const module = (await loader()) as { default?: unknown };

        return (module.default ?? module) as never;
    },
    title: (title) => (title ? `${title} – ${appName}` : appName),
    layout: () => AppLayout,
    strictMode: true,
    nonce: cspNonce(),
    progress: { color: '#007EBB' },
});
