import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Kopf, Leer } from '@/components/bausteine';
import { Auswahl, Eingabe, Textfeld } from '@/components/formular';
import { frist } from '@/lib/anzeige';
import type { Aufgabe } from '@/types/global';

type Zeile = Aufgabe & { fuer: string; erledigtVon: number };
type Wahl = { id: string; name: string };

export default function Aufgaben({
    aufgaben,
    klassen,
    lernende,
    heute,
}: {
    aufgaben: Zeile[];
    klassen: Wahl[];
    lernende: (Wahl & { klasse: string | null })[];
    heute: string;
}) {
    const [offen, setOffen] = useState<string | null>(null);
    const aufgabe = aufgaben.find((a) => a.id === offen);
    return (
        <>
            <Head title="Aufgaben" />
            <Kopf
                titel="Aufgaben"
                aktionen={
                    <button
                        type="button"
                        className="btn primaer"
                        onClick={() => setOffen('neu')}
                    >
                        Neue Aufgabe
                    </button>
                }
            />
            {offen === 'neu' || aufgabe ? (
                <Formular
                    key={offen}
                    aufgabe={aufgabe}
                    klassen={klassen}
                    lernende={lernende}
                    heute={heute}
                    fertig={() => setOffen(null)}
                />
            ) : null}
            {aufgaben.length ? (
                <ul className="liste">
                    {aufgaben.map((a) => (
                        <li key={a.id} className="eintrag flex-wrap">
                            <div className="text">
                                <div className="titel">{`${a.fach}: ${a.titel}`}</div>
                                {a.text ? (
                                    <p className="wrap-anywhere whitespace-pre-line">
                                        {a.text}
                                    </p>
                                ) : null}
                                <p className="small muted">
                                    {`${a.fuer}, ${frist(a.bis)}, ${a.erledigtVon} mal als erledigt markiert`}
                                </p>
                            </div>
                            <div className="aktionen">
                                <button
                                    type="button"
                                    className="btn klein"
                                    aria-label={`${a.titel} bearbeiten`}
                                    onClick={() => {
                                        setOffen(a.id);
                                        window.scrollTo({ top: 0 });
                                    }}
                                >
                                    Bearbeiten
                                </button>
                                <button
                                    type="button"
                                    className="btn klein gefahr"
                                    aria-label={`${a.titel} löschen`}
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                `Aufgabe «${a.titel}» löschen?`,
                                            )
                                        ) {
                                            router.delete(
                                                `/lehrperson/aufgaben/${a.id}`,
                                                { preserveScroll: true },
                                            );
                                        }
                                    }}
                                >
                                    Löschen
                                </button>
                            </div>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>Noch keine Aufgaben.</Leer>
            )}
        </>
    );
}

function Formular({
    aufgabe: a,
    klassen,
    lernende,
    heute,
    fertig,
}: {
    aufgabe?: Zeile;
    klassen: Wahl[];
    lernende: (Wahl & { klasse: string | null })[];
    heute: string;
    fertig: () => void;
}) {
    const form = useForm({
        subject: a?.fach ?? '',
        title: a?.titel ?? '',
        body: a?.text ?? '',
        due_on: a?.bis ?? heute,
        ziel: klassen.length === 1 ? `k:${klassen[0].id}` : '',
    });
    const fehler = form.errors as Record<string, string | undefined>;
    const optionen = { preserveScroll: true, onSuccess: fertig };
    return (
        <section className="karte">
            <h2>{a ? `Aufgabe für ${a.fuer}` : 'Neue Aufgabe'}</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.transform(({ ziel, ...rest }) => ({
                        ...rest,
                        klasse: ziel.startsWith('k:') ? ziel.slice(2) : null,
                        lernende: ziel.startsWith('p:') ? ziel.slice(2) : null,
                    }));
                    if (a) {
                        form.put(`/lehrperson/aufgaben/${a.id}`, optionen);
                    } else {
                        form.post('/lehrperson/aufgaben', optionen);
                    }
                }}
            >
                {a ? null : (
                    <Auswahl
                        name="Für"
                        wert={form.data.ziel}
                        aendern={(w) => form.setData('ziel', w)}
                        fehler={fehler.klasse ?? fehler.lernende}
                        leer="bitte wählen"
                        optionen={[
                            ...klassen.map((k): [string, string] => [
                                `k:${k.id}`,
                                `Klasse ${k.name}`,
                            ]),
                            ...lernende.map((l): [string, string] => [
                                `p:${l.id}`,
                                [l.name, l.klasse].filter(Boolean).join(', '),
                            ]),
                        ]}
                    />
                )}
                <div className="zeile">
                    <Eingabe
                        name="Fach"
                        wert={form.data.subject}
                        aendern={(w) => form.setData('subject', w)}
                        fehler={form.errors.subject}
                        maxLength={80}
                    />
                    <Eingabe
                        type="date"
                        name="Bis"
                        wert={form.data.due_on}
                        aendern={(w) => form.setData('due_on', w)}
                        fehler={form.errors.due_on}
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
                    name="Beschreibung (freiwillig)"
                    wert={form.data.body}
                    aendern={(w) => form.setData('body', w)}
                    fehler={form.errors.body}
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
