import { ChevronRight } from '@eduksx/ui/lucide';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Kopf, Leer } from '@/components/bausteine';
import {
    Auswahl,
    Eingabe,
    Feld,
    Mehrfachwahl,
    Textfeld,
} from '@/components/formular';
import { frist, zeitpunkt } from '@/lib/anzeige';

type Wahl = { id: string; name: string };
type Lernende = Wahl & { klasse: string | null };

export default function Dokumente({
    dokumente,
    klassen,
    lernende,
    stufen,
    heute,
}: {
    dokumente: {
        id: string;
        titel: string;
        frist: string | null;
        am: string;
        alle: number;
        offen: number;
    }[];
    klassen: Wahl[];
    lernende: Lernende[];
    stufen: Record<string, string>;
    heute: string;
}) {
    const [offen, setOffen] = useState(false);
    return (
        <>
            <Head title="Dokumente" />
            <Kopf
                titel="Dokumente"
                unter="Zum Unterschreiben durch die Familien"
                aktionen={
                    <button
                        type="button"
                        className="btn primaer"
                        onClick={() => setOffen(true)}
                    >
                        Neues Dokument
                    </button>
                }
            />
            {offen ? (
                <Formular
                    klassen={klassen}
                    lernende={lernende}
                    stufen={stufen}
                    heute={heute}
                    fertig={() => setOffen(false)}
                />
            ) : null}
            {dokumente.length ? (
                <ul className="liste">
                    {dokumente.map((d) => (
                        <li key={d.id}>
                            <Link
                                href={`/lehrperson/dokumente/${d.id}`}
                                className="eintrag"
                            >
                                <span className="text">
                                    <span className="titel block">
                                        {d.titel}
                                    </span>
                                    <span className="small muted">
                                        {[
                                            `verschickt ${zeitpunkt(d.am)}`,
                                            d.frist && d.offen
                                                ? frist(d.frist)
                                                : '',
                                        ]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </span>
                                </span>
                                {d.offen ? (
                                    <Badge
                                        cls="warnung"
                                        sym="!"
                                        text={`${d.offen} von ${d.alle} offen`}
                                    />
                                ) : (
                                    <Badge
                                        cls="erfolg"
                                        sym="✓"
                                        text="vollständig"
                                    />
                                )}
                                <ChevronRight aria-hidden="true" />
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>Noch nichts verschickt.</Leer>
            )}
        </>
    );
}

function Formular({
    klassen,
    lernende,
    stufen,
    heute,
    fertig,
}: {
    klassen: Wahl[];
    lernende: Lernende[];
    stufen: Record<string, string>;
    heute: string;
    fertig: () => void;
}) {
    const form = useForm<{
        title: string;
        description: string;
        due_on: string;
        signer_rule: string;
        signature_level: string;
        datei: File | null;
        klasse: string;
        lernende: string[];
    }>({
        title: '',
        description: '',
        due_on: '',
        signer_rule: 'one',
        signature_level: 'simple',
        datei: null,
        klasse: klassen[0]?.id ?? '',
        lernende: [],
    });
    return (
        <section className="karte">
            <h2>Neues Dokument</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.transform((d) => ({
                        ...d,
                        due_on: d.due_on || null,
                        klasse: d.klasse || null,
                        lernende: d.klasse ? null : d.lernende,
                    }));
                    form.post('/lehrperson/dokumente', {
                        forceFormData: true,
                    });
                }}
            >
                <Eingabe
                    name="Titel"
                    wert={form.data.title}
                    aendern={(w) => form.setData('title', w)}
                    fehler={form.errors.title}
                    maxLength={160}
                />
                <Feld
                    name="PDF-Datei"
                    fehler={form.errors.datei}
                    hinweis="Höchstens 10 MB"
                >
                    {(m) => (
                        <input
                            {...m}
                            type="file"
                            accept="application/pdf,.pdf"
                            onChange={(e) =>
                                form.setData(
                                    'datei',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                    )}
                </Feld>
                <Textfeld
                    name="Worum geht es? (freiwillig)"
                    wert={form.data.description}
                    aendern={(w) => form.setData('description', w)}
                    fehler={form.errors.description}
                    rows={3}
                />
                <div className="zeile">
                    <Auswahl
                        name="Für"
                        wert={form.data.klasse}
                        aendern={(w) => form.setData('klasse', w)}
                        fehler={form.errors.klasse}
                        leer="einzelne Lernende"
                        optionen={klassen.map((k) => [
                            k.id,
                            `Klasse ${k.name}`,
                        ])}
                    />
                    <Eingabe
                        type="date"
                        name="Frist (freiwillig)"
                        min={heute}
                        wert={form.data.due_on}
                        aendern={(w) => form.setData('due_on', w)}
                        fehler={form.errors.due_on}
                    />
                </div>
                {form.data.klasse ? null : (
                    <Mehrfachwahl
                        name="Lernende"
                        optionen={lernende}
                        gewaehlt={form.data.lernende}
                        aendern={(ids) => form.setData('lernende', ids)}
                        fehler={form.errors.lernende}
                    />
                )}
                <div className="zeile">
                    <Auswahl
                        name="Wer unterschreibt"
                        wert={form.data.signer_rule}
                        aendern={(w) => form.setData('signer_rule', w)}
                        fehler={form.errors.signer_rule}
                        optionen={[
                            ['one', 'eine sorgeberechtigte Person genügt'],
                            ['all', 'alle Sorgeberechtigten'],
                        ]}
                    />
                    <Auswahl
                        name="Art der Unterschrift"
                        wert={form.data.signature_level}
                        aendern={(w) => form.setData('signature_level', w)}
                        fehler={form.errors.signature_level}
                        hinweis={
                            form.data.signature_level === 'simple'
                                ? undefined
                                : 'Braucht EduKSX-Sign. Solange es nicht angebunden ist, kann niemand unterschreiben.'
                        }
                        optionen={Object.entries(stufen)}
                    />
                </div>
                <div className="aktionen">
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={form.processing}
                    >
                        Verschicken
                    </button>
                    <button type="button" className="btn" onClick={fertig}>
                        Abbrechen
                    </button>
                </div>
            </form>
        </section>
    );
}
