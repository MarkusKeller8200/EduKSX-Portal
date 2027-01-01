import { NativeSelect } from '@eduksx/ui';
import { useState } from 'react';
import { Badge, Leer } from '@/components/bausteine';
import Gesehen from '@/components/gesehen';
import Kindseite from '@/components/kindseite';
import { datum, note } from '@/lib/anzeige';
import type { Kind } from '@/types/global';
import { t } from '@/lib/sprache';

type Resultat = {
    id: string;
    art: string;
    fach: string;
    titel: string;
    am: string;
    note: number | null;
    punkte: string | null;
    kommentar: string | null;
    veroeffentlicht: boolean;
    gesehen: boolean;
    gesehenVon: string[];
};

export default function Resultate({
    kind,
    geschwister,
    resultate,
    darfBestaetigen,
}: {
    kind: Kind;
    geschwister: Kind[];
    resultate: Resultat[];
    darfBestaetigen: boolean;
}) {
    const [fach, setFach] = useState('');
    const faecher = [...new Set(resultate.map((r) => r.fach))].sort((a, b) =>
        a.localeCompare(b, 'de'),
    );
    const sichtbar = resultate.filter((r) => fach === '' || r.fach === fach);
    return (
        <Kindseite kind={kind} geschwister={geschwister} bereich="resultate">
            {faecher.length > 1 ? (
                <label className="suchfeld mb-4 grid max-w-xs gap-1">
                    <span className="font-medium">{t('Fach')}</span>
                    <NativeSelect
                        value={fach}
                        onChange={(e) => setFach(e.target.value)}
                    >
                        <option value="">{t('alle Fächer')}</option>
                        {faecher.map((f) => (
                            <option key={f}>{f}</option>
                        ))}
                    </NativeSelect>
                </label>
            ) : null}
            {sichtbar.length ? (
                <ul className="liste">
                    {sichtbar.map((r) => (
                        <li
                            key={r.id}
                            className={`eintrag ${r.gesehen ? '' : 'neu'}`}
                        >
                            <span className="note">
                                {r.note === null ? '–' : note(r.note)}
                                <span className="sr-only">
                                    {r.note === null
                                        ? t('ohne Note')
                                        : t(' Note')}
                                </span>
                            </span>
                            <div className="text">
                                <div className="titel">{`${r.fach}: ${r.titel}`}</div>
                                <p className="small muted">
                                    {[r.art, datum(r.am), r.punkte]
                                        .filter(Boolean)
                                        .join(', ')}
                                </p>
                                {r.kommentar ? <p>{r.kommentar}</p> : null}
                                <div className="mt-2 flex flex-wrap items-center gap-2">
                                    {r.veroeffentlicht ? (
                                        <Gesehen
                                            adresse={`/kinder/${kind.id}/resultate/${r.id}`}
                                            titel={r.titel}
                                            gesehen={r.gesehen}
                                            gesehenVon={r.gesehenVon}
                                            darf={darfBestaetigen}
                                        />
                                    ) : (
                                        <Badge
                                            cls="warnung"
                                            sym="○"
                                            text={t('Entwurf')}
                                        />
                                    )}
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>{t('Noch keine Noten oder Prüfungsresultate.')}</Leer>
            )}
        </Kindseite>
    );
}
