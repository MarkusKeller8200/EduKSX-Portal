import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Kopf, Leer } from '@/components/bausteine';
import {
    Auswahl,
    Eingabe,
    Haken,
    Mehrfachwahl,
    Textfeld,
} from '@/components/formular';
import { datum } from '@/lib/anzeige';
import type { Eintrag } from '@/pages/familie/journal';

type Zeile = Eintrag & { kind: string; eigener: boolean };
type Person = { id: string; name: string; klasse: string | null };

export default function Journal({
    eintraege,
    lernende,
    arten,
    heute,
    fuer,
}: {
    eintraege: Zeile[];
    lernende: Person[];
    arten: Record<string, string>;
    heute: string;
    fuer: string | null;
}) {
    const [offen, setOffen] = useState<string | null>(fuer ? 'neu' : null);
    const eintrag = eintraege.find((e) => e.id === offen);
    return (
        <>
            <Head title="Journal" />
            <Kopf
                titel="Journal"
                aktionen={
                    <button
                        type="button"
                        className="btn primaer"
                        onClick={() => setOffen('neu')}
                    >
                        Neuer Eintrag
                    </button>
                }
            />
            {offen === 'neu' || eintrag ? (
                <Formular
                    key={offen}
                    eintrag={eintrag}
                    lernende={lernende}
                    arten={arten}
                    heute={heute}
                    fuer={fuer}
                    fertig={() => setOffen(null)}
                />
            ) : null}
            {eintraege.length ? (
                eintraege.map((e) => (
                    <article key={e.id} className="karte">
                        <h2>{e.titel}</h2>
                        <p className="small muted">
                            {`${e.kind}, ${datum(e.am)}, ${e.von}`}
                        </p>
                        <div className="my-2 flex flex-wrap gap-2">
                            <Badge cls="neutral" sym="•" text={e.artText} />
                            {e.fuerKind ? null : (
                                <Badge
                                    cls="info"
                                    sym="○"
                                    text="nur für die Eltern"
                                />
                            )}
                        </div>
                        <p className="wrap-anywhere whitespace-pre-line">
                            {e.text}
                        </p>
                        <p className="small muted mt-2">
                            {e.gesehenVon.length
                                ? `Gesehen von ${e.gesehenVon.join(', ')}`
                                : 'Noch von niemandem als gesehen bestätigt'}
                        </p>
                        {e.eigener ? (
                            <div className="aktionen mt-3">
                                <button
                                    type="button"
                                    className="btn klein"
                                    aria-label={`${e.titel} bearbeiten`}
                                    onClick={() => {
                                        setOffen(e.id);
                                        window.scrollTo({ top: 0 });
                                    }}
                                >
                                    Bearbeiten
                                </button>
                                <button
                                    type="button"
                                    className="btn klein gefahr"
                                    aria-label={`${e.titel} löschen`}
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                `Eintrag «${e.titel}» löschen?`,
                                            )
                                        ) {
                                            router.delete(
                                                `/lehrperson/journal/${e.id}`,
                                                { preserveScroll: true },
                                            );
                                        }
                                    }}
                                >
                                    Löschen
                                </button>
                            </div>
                        ) : null}
                    </article>
                ))
            ) : (
                <Leer>Noch keine Einträge.</Leer>
            )}
        </>
    );
}

function Formular({
    eintrag: e,
    lernende,
    arten,
    heute,
    fuer,
    fertig,
}: {
    eintrag?: Zeile;
    lernende: Person[];
    arten: Record<string, string>;
    heute: string;
    fuer: string | null;
    fertig: () => void;
}) {
    const form = useForm({
        lernende: fuer && !e ? [fuer] : ([] as string[]),
        category: e?.art ?? Object.keys(arten)[0],
        title: e?.titel ?? '',
        body: e?.text ?? '',
        occurred_on: e?.am ?? heute,
        is_visible_to_student: e?.fuerKind ?? true,
    });
    const optionen = { preserveScroll: true, onSuccess: fertig };
    return (
        <section className="karte">
            <h2>{e ? `Eintrag für ${e.kind}` : 'Neuer Eintrag'}</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(x) => {
                    x.preventDefault();
                    if (e) {
                        form.put(`/lehrperson/journal/${e.id}`, optionen);
                    } else {
                        form.post('/lehrperson/journal', optionen);
                    }
                }}
            >
                {e ? null : (
                    <Mehrfachwahl
                        name="Für"
                        optionen={lernende}
                        gewaehlt={form.data.lernende}
                        aendern={(ids) => form.setData('lernende', ids)}
                        fehler={form.errors.lernende}
                    />
                )}
                <div className="zeile">
                    <Auswahl
                        name="Art"
                        wert={form.data.category}
                        aendern={(w) => form.setData('category', w)}
                        fehler={form.errors.category}
                        optionen={Object.entries(arten)}
                    />
                    <Eingabe
                        type="date"
                        name="Datum"
                        max={heute}
                        wert={form.data.occurred_on}
                        aendern={(w) => form.setData('occurred_on', w)}
                        fehler={form.errors.occurred_on}
                    />
                </div>
                <Eingabe
                    name="Titel"
                    wert={form.data.title}
                    aendern={(w) => form.setData('title', w)}
                    fehler={form.errors.title}
                    maxLength={160}
                />
                <Textfeld
                    name="Text"
                    wert={form.data.body}
                    aendern={(w) => form.setData('body', w)}
                    fehler={form.errors.body}
                    hinweis="Die Familie liest mit. Bitte keine Namen anderer Kinder."
                    maxLength={5000}
                />
                <Haken
                    name="Das Kind sieht den Eintrag auch"
                    an={form.data.is_visible_to_student}
                    aendern={(an) => form.setData('is_visible_to_student', an)}
                />
                <div className="aktionen">
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={form.processing}
                    >
                        Speichern
                    </button>
                    <button type="button" className="btn" onClick={fertig}>
                        Abbrechen
                    </button>
                </div>
            </form>
        </section>
    );
}
