import { Smartphone, X } from '@eduksx/ui/lucide';
import { useState, useSyncExternalStore } from 'react';
import {
    installieren,
    installStand,
    istApple,
    istInstalliert,
} from '@/lib/app';

const MERKER = 'eduksx:portal:installhinweis';

/** Hinweis zum Installieren der App, bis man ihn schliesst oder die App installiert ist. */
export default function Einrichten() {
    const ereignis = useSyncExternalStore(
        installStand.abonnieren,
        installStand.lesen,
    );
    const [zu, setZu] = useState(() => {
        try {
            return localStorage.getItem(MERKER) === 'zu';
        } catch {
            return true;
        }
    });
    if (zu || istInstalliert() || (!ereignis && !istApple())) {
        return null;
    }
    return (
        <aside
            className="karte flex items-start gap-3"
            aria-label="App installieren"
        >
            <Smartphone aria-hidden="true" className="mt-1 size-6 flex-none" />
            <div className="min-w-0 flex-1">
                <p className="font-semibold">Portal als App</p>
                {ereignis ? (
                    <button
                        type="button"
                        className="btn primaer mt-2"
                        onClick={() => void installieren()}
                    >
                        Installieren
                    </button>
                ) : (
                    <p>
                        In Safari auf «Teilen» tippen und «Zum Home-Bildschirm»
                        wählen. Erst danach sind Meldungen auf diesem Gerät
                        möglich.
                    </p>
                )}
            </div>
            <button
                type="button"
                className="btn klein"
                aria-label="Hinweis schliessen"
                onClick={() => {
                    try {
                        localStorage.setItem(MERKER, 'zu');
                    } catch {
                        // ohne Speicher erscheint der Hinweis wieder
                    }
                    setZu(true);
                }}
            >
                <X aria-hidden="true" />
            </button>
        </aside>
    );
}
