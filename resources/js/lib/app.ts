/** Installierte App und Push auf dem Gerät */
import { t } from '@/lib/sprache';

type InstallEreignis = Event & {
    prompt: () => Promise<{ outcome: 'accepted' | 'dismissed' }>;
};

let ereignis: InstallEreignis | null = null;
const hoerer = new Set<() => void>();
const melden = () => hoerer.forEach((h) => h());

export function appStarten(): void {
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        ereignis = e as InstallEreignis;
        melden();
    });
    window.addEventListener('appinstalled', () => {
        ereignis = null;
        melden();
    });
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker
            .register('/sw.js')
            .then(() => pushtextMerken())
            .catch(() => undefined);
    }
}

/** Der Service Worker kennt die Übersetzungen nicht; er liest den Text für Meldungen aus seinem Speicher. */
async function pushtextMerken(): Promise<void> {
    const speicher = await caches.open('portal-ohne-netz-1');
    await speicher.put(
        '/push-text',
        Response.json({
            text: t('Es gibt etwas Neues von der Schule.'),
            sprache: document.documentElement.lang,
        }),
    );
}

export const installStand = {
    abonnieren: (h: () => void) => {
        hoerer.add(h);
        return () => {
            hoerer.delete(h);
        };
    },
    lesen: () => ereignis,
};

export async function installieren(): Promise<void> {
    await ereignis?.prompt();
    ereignis = null;
    melden();
}

export const istInstalliert = () =>
    window.matchMedia('(display-mode: standalone)').matches ||
    (navigator as { standalone?: boolean }).standalone === true;

/** iPad meldet sich als Mac, hat aber einen Touchscreen */
export const istApple = () =>
    /iPhone|iPad|iPod/.test(navigator.userAgent) ||
    (navigator.userAgent.includes('Macintosh') && navigator.maxTouchPoints > 1);

export const pushMoeglich = () =>
    window.isSecureContext &&
    'serviceWorker' in navigator &&
    'PushManager' in window &&
    'Notification' in window;

function bytes(base64url: string): Uint8Array<ArrayBuffer> {
    const roh = atob(base64url.replaceAll('-', '+').replaceAll('_', '/'));
    const feld = new Uint8Array(roh.length);
    for (let i = 0; i < roh.length; i++) {
        feld[i] = roh.charCodeAt(i);
    }
    return feld;
}

function gleich(a: ArrayBuffer | null, b: Uint8Array): boolean {
    const x = new Uint8Array(a ?? new ArrayBuffer(0));
    return x.length === b.length && x.every((wert, i) => wert === b[i]);
}

/** Fragt nach der Erlaubnis und liefert die Adresse des Geräts beim Push-Dienst. */
export async function pushEinschalten(schluessel: string): Promise<string> {
    if ((await Notification.requestPermission()) !== 'granted') {
        throw new Error(
            t(
                'Der Browser lässt keine Meldungen zu. Bitte in den Einstellungen des Browsers für diese Seite erlauben.',
            ),
        );
    }
    const dienst = await navigator.serviceWorker.ready;
    const key = bytes(schluessel);
    let abo = await dienst.pushManager.getSubscription();
    if (abo && !gleich(abo.options.applicationServerKey, key)) {
        await abo.unsubscribe();
        abo = null;
    }
    abo ??= await dienst.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: key,
    });
    return abo.endpoint;
}

export async function pushAusschalten(): Promise<void> {
    const dienst = await navigator.serviceWorker?.getRegistration();
    await (await dienst?.pushManager?.getSubscription())?.unsubscribe();
}

/** «iPhone», «Android», «Windows»: genügt, um das eigene Gerät zu erkennen */
export function geraetename(): string {
    const u = navigator.userAgent;
    const geraet = /iPhone/.test(u)
        ? 'iPhone'
        : istApple()
          ? 'iPad'
          : /Android/.test(u)
            ? 'Android-Gerät'
            : /Windows/.test(u)
              ? 'Windows-Computer'
              : /Mac/.test(u)
                ? 'Mac'
                : 'Gerät';
    const browser = /Edg\//.test(u)
        ? 'Edge'
        : /Firefox\//.test(u)
          ? 'Firefox'
          : /Chrome\//.test(u)
            ? 'Chrome'
            : /Safari\//.test(u)
              ? 'Safari'
              : '';
    return browser ? `${geraet}, ${browser}` : geraet;
}
