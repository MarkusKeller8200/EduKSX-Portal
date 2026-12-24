import { NativeSelect } from '@eduksx/ui';
import { router, usePage } from '@inertiajs/react';
import { t } from '@/lib/sprache';

/** Sprache der Bedienung; die Seite lädt danach neu (siehe Layout) */
export default function Sprachwahl() {
    const { sprache, sprachen } = usePage().props;
    const auswahl = Object.entries(sprachen);
    if (auswahl.length < 2) {
        return null;
    }
    return (
        <label className="mb-4 flex flex-wrap items-center gap-2">
            {/* Wer kein Deutsch liest, erkennt das Feld am englischen Wort */}
            <span className="font-medium">
                {sprache === 'en' ? 'Language' : `${t('Sprache')} / Language`}
            </span>
            <span className="w-44">
                <NativeSelect
                    value={sprache}
                    onChange={(e) =>
                        router.post(
                            '/sprache',
                            { sprache: e.target.value },
                            { preserveScroll: true },
                        )
                    }
                >
                    {auswahl.map(([code, name]) => (
                        <option key={code} value={code} lang={code}>
                            {name}
                        </option>
                    ))}
                </NativeSelect>
            </span>
        </label>
    );
}
