import { Button, Card } from '@eduksx/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Kopf, Leer, Stand } from '@/components/bausteine';
import { Eingabe } from '@/components/formular';
import { zeitraum } from '@/lib/anzeige';
import type { Absenz } from '@/types/global';

type Zeile = Absenz & { kind: string; kindId: string; klasse: string | null };

export default function Absenzen({
    stand,
    absenzen,
    gesuche,
    schulleitung,
}: {
    stand: 'offen' | 'alle';
    absenzen: Zeile[];
    /** Seite der Schulleitung: nur Gesuche um Dispensation */
    gesuche: boolean;
    /** Über Gesuche entscheidet die Schulleitung */
    schulleitung: boolean;
}) {
    const adresse = gesuche ? '/schulleitung/gesuche' : '/lehrperson/absenzen';
    const titel = gesuche ? 'Gesuche um Dispensation' : 'Absenzen';
    return (
        <>
            <Head title={titel} />
            <Kopf titel={titel} />
            <nav className="reiter" aria-label="Auswahl">
                {(
                    [
                        ['offen', gesuche ? 'Zu entscheiden' : 'Zu bestätigen'],
                        ['alle', 'Alle der letzten 90 Tage'],
                    ] as const
                ).map(([wert, text]) => (
                    <Link
                        key={wert}
                        className="reiterlink"
                        href={`${adresse}?stand=${wert}`}
                        aria-current={stand === wert ? 'page' : undefined}
                    >
                        {text}
                    </Link>
                ))}
            </nav>
            {absenzen.length ? (
                absenzen.map((a) => (
                    <Karte
                        key={a.id}
                        absenz={a}
                        adresse={adresse}
                        nurLesen={
                            schulleitung &&
                            !gesuche &&
                            a.art === 'leave_request'
                        }
                    />
                ))
            ) : (
                <Leer>
                    {gesuche
                        ? stand === 'offen'
                            ? 'Kein Gesuch wartet auf einen Entscheid.'
                            : 'Keine Gesuche in den letzten 90 Tagen.'
                        : stand === 'offen'
                          ? 'Keine Absenz wartet auf Bestätigung.'
                          : 'Keine Absenzen in den letzten 90 Tagen.'}
                </Leer>
            )}
        </>
    );
}

function Karte({
    absenz: a,
    adresse,
    nurLesen,
}: {
    absenz: Zeile;
    adresse: string;
    nurLesen: boolean;
}) {
    const form = useForm({ status: 'confirmed', note: '' });
    const entscheiden = (status: string) => {
        form.transform((d) => ({ ...d, status }));
        form.put(`${adresse}/${a.id}`, { preserveScroll: true });
    };
    return (
        <Card className="mb-4 px-5" aria-label={`${a.kind}, ${a.artText}`}>
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2>{a.kind}</h2>
                    <p>
                        {`${a.artText}, ${zeitraum(a.von, a.bis)}`}
                        {a.von === a.bis ? ` (${a.teil})` : ''}
                    </p>
                    <p className="small muted">
                        {[
                            a.klasse,
                            a.gemeldetVon
                                ? `gemeldet von ${a.gemeldetVon}`
                                : '',
                        ]
                            .filter(Boolean)
                            .join(', ')}
                    </p>
                </div>
                <Stand status={a.status} text={a.statusText} />
            </div>
            {a.bemerkung ? (
                <p className="mt-2 wrap-anywhere whitespace-pre-line">
                    {a.bemerkung}
                </p>
            ) : null}
            {a.antwort ? (
                <p className="mt-2">
                    <strong>Antwort:</strong> {a.antwort}
                </p>
            ) : null}
            {a.status !== 'reported' ? null : nurLesen ? (
                <p className="small muted mt-2">
                    Über dieses Gesuch entscheidet die Schulleitung.
                </p>
            ) : (
                <form
                    className="formular mt-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        entscheiden('confirmed');
                    }}
                >
                    <Eingabe
                        name="Antwort an die Familie (freiwillig)"
                        wert={form.data.note}
                        aendern={(w) => form.setData('note', w)}
                        fehler={form.errors.note}
                        maxLength={1000}
                    />
                    <div className="aktionen">
                        <Button
                            type="submit"
                            size="lg"
                            disabled={form.processing}
                        >
                            {a.art === 'leave_request'
                                ? 'Bewilligen'
                                : 'Bestätigen'}
                        </Button>
                        <Button
                            variant="outline"
                            size="lg"
                            disabled={form.processing}
                            onClick={() => entscheiden('rejected')}
                        >
                            Ablehnen
                        </Button>
                    </div>
                </form>
            )}
        </Card>
    );
}
