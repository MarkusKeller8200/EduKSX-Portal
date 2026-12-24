import { Button } from '@eduksx/ui';
import { Smartphone, X } from '@eduksx/ui/lucide';
import { useState, useSyncExternalStore } from 'react';
import {
    installieren,
    installStand,
    istApple,
    istInstalliert,
} from '@/lib/app';
import { t } from '@/lib/sprache';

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
            className="mb-4 flex items-start gap-3 rounded-xl border bg-card p-4"
            aria-label={t('App installieren')}
        >
            <Smartphone aria-hidden="true" className="mt-1 size-6 flex-none" />
            <div className="min-w-0 flex-1">
                <p className="font-semibold">{t('Portal als App')}</p>
                {ereignis ? (
                    <Button
                        size="lg"
                        className="mt-2"
                        onClick={() => void installieren()}
                    >
                        {t('Installieren')}
                    </Button>
                ) : (
                    <p>
                        {t(
                            'In Safari auf «Teilen» tippen und «Zum Home-Bildschirm» wählen. Erst danach sind Meldungen auf diesem Gerät möglich.',
                        )}
                    </p>
                )}
            </div>
            <Button
                variant="outline"
                aria-label={t('Hinweis schliessen')}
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
            </Button>
        </aside>
    );
}
