import { Button } from '@eduksx/ui';
import { useState } from 'react';
import { Auswahl, Eingabe, Wahl } from '@/components/formular';
import { termintag } from '@/lib/anzeige';

export type Fragedaten = {
    frage: string;
    frage_bis: string;
    antworten: string[];
    /** Ortszeit der Schule, «2027-01-14T16:20» */
    termine: { von: string; bis: string }[];
};

export const KEINE_FRAGE: Fragedaten = {
    frage: '',
    frage_bis: '',
    antworten: ['', ''],
    termine: [],
};

const uhr = (minuten: number) =>
    `${String(Math.floor(minuten / 60)).padStart(2, '0')}:${String(minuten % 60).padStart(2, '0')}`;
const minuten = (zeit: string) => {
    const [h = 0, m = 0] = zeit.split(':').map(Number);
    return h * 60 + m;
};

/** Lehrperson: Umfrage oder Termine an eine Mitteilung hängen */
export default function FrageErfassen({
    daten,
    aendern,
    fehler,
}: {
    daten: Fragedaten;
    aendern: (daten: Partial<Fragedaten>) => void;
    fehler: Record<string, string | undefined>;
}) {
    const [tag, setTag] = useState('');
    const [ab, setAb] = useState('16:00');
    const [ende, setEnde] = useState('18:00');
    const [dauer, setDauer] = useState('20');
    const neue = () => {
        const liste: Fragedaten['termine'] = [];
        for (
            let m = minuten(ab);
            m + Number(dauer) <= minuten(ende);
            m += Number(dauer)
        ) {
            liste.push({
                von: `${tag}T${uhr(m)}`,
                bis: `${tag}T${uhr(m + Number(dauer))}`,
            });
        }
        return liste.filter(
            (n) => !daten.termine.some((x) => x.von < n.bis && n.von < x.bis),
        );
    };
    const erste = (feld: string) =>
        fehler[feld] ??
        Object.entries(fehler).find(([k]) => k.startsWith(`${feld}.`))?.[1];
    return (
        <>
            <Wahl
                name="Antworten"
                wert={daten.frage}
                aendern={(frage) => aendern({ frage })}
                optionen={[
                    ['', 'keine, nur informieren'],
                    ['choice', 'Umfrage'],
                    ['appointment', 'Termine zum Buchen'],
                ]}
            />
            {daten.frage === 'choice' ? (
                <fieldset>
                    <legend className="font-medium">Mögliche Antworten</legend>
                    {daten.antworten.map((text, i) => (
                        // Reihenfolge ändert sich nur durch Entfernen
                        // oxlint-disable-next-line react/no-array-index-key
                        <div key={i} className="zeile items-end">
                            <Eingabe
                                name={`Antwort ${i + 1}`}
                                wert={text}
                                maxLength={80}
                                aendern={(w) =>
                                    aendern({
                                        antworten: daten.antworten.map((a, j) =>
                                            j === i ? w : a,
                                        ),
                                    })
                                }
                            />
                            {daten.antworten.length > 2 ? (
                                <Button
                                    variant="ghost"
                                    size="lg"
                                    aria-label={`Antwort ${i + 1} entfernen`}
                                    onClick={() =>
                                        aendern({
                                            antworten: daten.antworten.filter(
                                                (_, j) => j !== i,
                                            ),
                                        })
                                    }
                                >
                                    Entfernen
                                </Button>
                            ) : null}
                        </div>
                    ))}
                    {daten.antworten.length < 6 ? (
                        <Button
                            variant="outline"
                            onClick={() =>
                                aendern({ antworten: [...daten.antworten, ''] })
                            }
                        >
                            Antwort hinzufügen
                        </Button>
                    ) : null}
                    {erste('antworten') ? (
                        <p className="fehlertext" role="alert">
                            {erste('antworten')}
                        </p>
                    ) : null}
                    <p className="small muted">
                        Für eine verbindliche Zustimmung senden Sie ein Dokument
                        zum Unterschreiben.
                    </p>
                </fieldset>
            ) : null}
            {daten.frage === 'appointment' ? (
                <fieldset>
                    <legend className="font-medium">Termine</legend>
                    <div className="zeile">
                        <Eingabe
                            name="Tag"
                            type="date"
                            wert={tag}
                            aendern={setTag}
                        />
                        <Eingabe
                            name="Von"
                            type="time"
                            wert={ab}
                            aendern={setAb}
                        />
                        <Eingabe
                            name="Bis"
                            type="time"
                            wert={ende}
                            aendern={setEnde}
                        />
                        <Auswahl
                            name="Dauer"
                            wert={dauer}
                            aendern={setDauer}
                            optionen={['10', '15', '20', '30', '45', '60'].map(
                                (d) => [d, `${d} Minuten`],
                            )}
                        />
                    </div>
                    <Button
                        variant="outline"
                        disabled={!tag || neue().length === 0}
                        onClick={() =>
                            aendern({
                                termine: [...daten.termine, ...neue()].sort(
                                    (a, b) => a.von.localeCompare(b.von),
                                ),
                            })
                        }
                    >
                        {tag && neue().length
                            ? `${neue().length} Termine hinzufügen`
                            : 'Termine hinzufügen'}
                    </Button>
                    {daten.termine.length ? (
                        <ul className="my-2 flex list-none flex-wrap gap-2 p-0">
                            {daten.termine.map((z) => (
                                <li key={z.von}>
                                    <Button
                                        variant="outline"
                                        aria-label={`${termintag(z.von.slice(0, 10))}, ${z.von.slice(11)} entfernen`}
                                        onClick={() =>
                                            aendern({
                                                termine: daten.termine.filter(
                                                    (x) => x !== z,
                                                ),
                                            })
                                        }
                                    >
                                        {termintag(z.von.slice(0, 10))},{' '}
                                        {z.von.slice(11)}{' '}
                                        <span aria-hidden="true">×</span>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    ) : null}
                    {erste('termine') ? (
                        <p className="fehlertext" role="alert">
                            {erste('termine')}
                        </p>
                    ) : null}
                    <p className="small muted">
                        Jeder Termin lässt sich einmal buchen, je Person und
                        Kind einer.
                    </p>
                </fieldset>
            ) : null}
            {daten.frage ? (
                <Eingabe
                    name="Antworten möglich bis"
                    type="date"
                    wert={daten.frage_bis}
                    aendern={(frage_bis) => aendern({ frage_bis })}
                    fehler={fehler.frage_bis}
                />
            ) : null}
        </>
    );
}
