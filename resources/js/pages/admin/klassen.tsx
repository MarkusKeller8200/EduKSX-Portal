import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Kopf, Leer } from '@/components/bausteine';
import { Eingabe, Haken, Mehrfachwahl } from '@/components/formular';
import { anzahl } from '@/lib/anzeige';

type Klasse = {
    id: string;
    name: string;
    school_year: number;
    jahr: string;
    is_active: boolean;
    lernende: number;
    teachers: string[];
    namen: string[];
    /** von einem anderen Programm über die Schnittstelle geliefert */
    geliefert: boolean;
};
type Person = { id: string; name: string };

export default function Klassen({
    klassen,
    lehrpersonen,
    schuljahr,
}: {
    klassen: Klasse[];
    lehrpersonen: Person[];
    schuljahr: number;
}) {
    const [offen, setOffen] = useState<string | null>(null);
    const klasse = klassen.find((k) => k.id === offen);
    return (
        <>
            <Head title="Klassen" />
            <Kopf
                titel="Klassen"
                unter="Eine Lehrperson sieht nur die Lernenden ihrer Klassen."
                aktionen={
                    <button
                        type="button"
                        className="btn primaer"
                        onClick={() => setOffen('neu')}
                    >
                        Klasse anlegen
                    </button>
                }
            />
            {offen === 'neu' || klasse ? (
                <Formular
                    key={offen}
                    klasse={klasse}
                    lehrpersonen={lehrpersonen}
                    schuljahr={schuljahr}
                    fertig={() => setOffen(null)}
                />
            ) : null}
            {klassen.length ? (
                <ul className="liste">
                    {klassen.map((k) => (
                        <li key={k.id} className="eintrag flex-wrap">
                            <div className="text">
                                <div className="titel">{`${k.name}, ${k.jahr}`}</div>
                                <p className="small muted">
                                    {`${anzahl(k.lernende, 'lernende Person', 'Lernende')}, ${k.namen.join(', ') || 'noch keine Lehrperson'}`}
                                </p>
                            </div>
                            {k.geliefert ? (
                                <Badge
                                    cls="info"
                                    sym="↓"
                                    text="aus der Schnittstelle"
                                />
                            ) : null}
                            {k.is_active ? null : (
                                <Badge
                                    cls="neutral"
                                    sym="○"
                                    text="abgeschlossen"
                                />
                            )}
                            <button
                                type="button"
                                className="btn klein"
                                aria-label={`${k.name} bearbeiten`}
                                onClick={() => {
                                    setOffen(k.id);
                                    window.scrollTo({ top: 0 });
                                }}
                            >
                                Bearbeiten
                            </button>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>Noch keine Klassen.</Leer>
            )}
        </>
    );
}

function Formular({
    klasse,
    lehrpersonen,
    schuljahr,
    fertig,
}: {
    klasse?: Klasse;
    lehrpersonen: Person[];
    schuljahr: number;
    fertig: () => void;
}) {
    const form = useForm({
        name: klasse?.name ?? '',
        school_year: String(klasse?.school_year ?? schuljahr),
        is_active: klasse?.is_active ?? true,
        teachers: klasse?.teachers ?? [],
    });
    const optionen = { preserveScroll: true, onSuccess: fertig };
    return (
        <section className="karte">
            <h2>{klasse ? klasse.name : 'Neue Klasse'}</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    if (klasse) {
                        form.put(`/admin/klassen/${klasse.id}`, optionen);
                    } else {
                        form.post('/admin/klassen', optionen);
                    }
                }}
            >
                <div className="zeile">
                    <Eingabe
                        name="Name"
                        wert={form.data.name}
                        aendern={(w) => form.setData('name', w)}
                        fehler={form.errors.name}
                    />
                    <Eingabe
                        type="number"
                        name="Schuljahr, Beginn"
                        hinweis="Jahr, in dem das Schuljahr beginnt"
                        wert={form.data.school_year}
                        aendern={(w) => form.setData('school_year', w)}
                        fehler={form.errors.school_year}
                    />
                </div>
                {lehrpersonen.length ? (
                    <Mehrfachwahl
                        name="Lehrpersonen"
                        optionen={lehrpersonen}
                        gewaehlt={form.data.teachers}
                        aendern={(ids) => form.setData('teachers', ids)}
                        fehler={form.errors.teachers}
                    />
                ) : (
                    <p className="meldung">
                        Zuerst unter Konten eine Lehrperson anlegen.
                    </p>
                )}
                <Haken
                    name="Klasse ist aktiv"
                    an={form.data.is_active}
                    aendern={(an) => form.setData('is_active', an)}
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
