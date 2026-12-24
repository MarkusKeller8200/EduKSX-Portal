import { Head, Link, useForm } from '@inertiajs/react';
import { Kopf, Leer } from '@/components/bausteine';
import { Auswahl, Eingabe } from '@/components/formular';
import Tabellenrahmen from '@/components/tabellenrahmen';
import { anzahl, note } from '@/lib/anzeige';

type Zeile = {
    student_id: string;
    name: string;
    note: number | null;
    punkte: string | null;
    kommentar: string | null;
};
type Kopfdaten = { art: string; fach: string; titel: string; am: string };

const zahl = (text: string) => Number(text.replace(',', '.'));

export default function Erfassen({
    klasse,
    arten,
    kopf,
    bestehend,
    veroeffentlicht,
    zeilen,
}: {
    klasse: { id: string; name: string };
    arten: Record<string, string>;
    kopf: Kopfdaten;
    bestehend: boolean;
    veroeffentlicht: boolean;
    zeilen: Zeile[];
}) {
    const form = useForm({
        klasse: klasse.id,
        kind: kopf.art,
        subject: kopf.fach,
        title: kopf.titel,
        assessed_on: kopf.am,
        eintraege: zeilen.map((z) => ({
            student_id: z.student_id,
            note: z.note === null ? '' : String(z.note),
            punkte: z.punkte ?? '',
            kommentar: z.kommentar ?? '',
        })),
    });
    const fehler = form.errors as Record<string, string | undefined>;
    const setzen = (
        i: number,
        feld: 'note' | 'punkte' | 'kommentar',
        wert: string,
    ) =>
        form.setData(
            'eintraege',
            form.data.eintraege.map((z, j) =>
                j === i ? { ...z, [feld]: wert } : z,
            ),
        );
    const noten = form.data.eintraege
        .filter((z) => z.note.trim() !== '')
        .map((z) => zahl(z.note))
        .filter((n) => n >= 1 && n <= 6);
    const speichern = (veroeffentlichen: boolean) => {
        form.transform((d) => ({
            ...d,
            veroeffentlichen,
            bisher: bestehend
                ? {
                      kind: kopf.art,
                      subject: kopf.fach,
                      title: kopf.titel,
                      assessed_on: kopf.am,
                  }
                : null,
            eintraege: d.eintraege.map((z) => ({
                ...z,
                note: z.note.trim().replace(',', '.') || null,
            })),
        }));
        form.put('/lehrperson/resultate', { preserveScroll: 'errors' });
    };
    return (
        <>
            <Head title={`Resultate ${klasse.name}`} />
            <Link href="/lehrperson/resultate" className="textlink">
                Alle Noten und Prüfungen
            </Link>
            <Kopf titel={`Resultate ${klasse.name}`} />
            {zeilen.length === 0 ? (
                <Leer>In dieser Klasse ist noch niemand.</Leer>
            ) : (
                <form
                    className="formular"
                    noValidate
                    onSubmit={(e) => {
                        e.preventDefault();
                        speichern(true);
                    }}
                >
                    <div className="zeile">
                        <Auswahl
                            name="Art"
                            wert={form.data.kind}
                            aendern={(w) => form.setData('kind', w)}
                            fehler={fehler.kind}
                            optionen={Object.entries(arten)}
                        />
                        <Eingabe
                            name="Fach"
                            wert={form.data.subject}
                            aendern={(w) => form.setData('subject', w)}
                            fehler={fehler.subject}
                            maxLength={80}
                        />
                        <Eingabe
                            name="Titel"
                            wert={form.data.title}
                            aendern={(w) => form.setData('title', w)}
                            fehler={fehler.title}
                            maxLength={160}
                        />
                        <Eingabe
                            type="date"
                            name="Datum"
                            wert={form.data.assessed_on}
                            aendern={(w) => form.setData('assessed_on', w)}
                            fehler={fehler.assessed_on}
                        />
                    </div>
                    <Tabellenrahmen className="stapelt paarweise">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Name</th>
                                    <th scope="col" className="w-24">
                                        Note
                                    </th>
                                    <th scope="col" className="w-32">
                                        Punkte
                                    </th>
                                    <th scope="col">Kommentar</th>
                                </tr>
                            </thead>
                            <tbody>
                                {zeilen.map((z, i) => (
                                    <tr key={z.student_id}>
                                        <th scope="row">{z.name}</th>
                                        {(
                                            [
                                                ['note', 'Note'],
                                                ['punkte', 'Punkte'],
                                                ['kommentar', 'Kommentar'],
                                            ] as const
                                        ).map(([feld, titel]) => {
                                            const f =
                                                fehler[
                                                    `eintraege.${i}.${feld}`
                                                ];
                                            return (
                                                <td
                                                    key={feld}
                                                    data-titel={titel}
                                                >
                                                    <input
                                                        type="text"
                                                        inputMode={
                                                            feld === 'note'
                                                                ? 'decimal'
                                                                : undefined
                                                        }
                                                        aria-label={`${titel} für ${z.name}`}
                                                        aria-invalid={
                                                            f ? true : undefined
                                                        }
                                                        aria-describedby={
                                                            f
                                                                ? `f-${feld}-${i}`
                                                                : undefined
                                                        }
                                                        value={
                                                            form.data.eintraege[
                                                                i
                                                            ][feld]
                                                        }
                                                        onChange={(e) =>
                                                            setzen(
                                                                i,
                                                                feld,
                                                                e.target.value,
                                                            )
                                                        }
                                                    />
                                                    {f ? (
                                                        <span
                                                            id={`f-${feld}-${i}`}
                                                            className="fehlertext"
                                                            role="alert"
                                                        >
                                                            {f}
                                                        </span>
                                                    ) : null}
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                    <p className="small muted">
                        {noten.length
                            ? `Durchschnitt ${note(noten.reduce((a, b) => a + b, 0) / noten.length)} aus ${anzahl(noten.length, 'Note', 'Noten')}, nur für Sie sichtbar. `
                            : ''}
                        Leere Zeilen werden nicht gespeichert. Die Familien
                        sehen Entwürfe nicht.
                    </p>
                    {fehler.eintraege ? (
                        <p className="fehlertext" role="alert">
                            {fehler.eintraege}
                        </p>
                    ) : null}
                    <div className="aktionen">
                        <button
                            type="submit"
                            className="btn primaer"
                            disabled={form.processing}
                        >
                            {veroeffentlicht
                                ? 'Änderungen speichern'
                                : 'Veröffentlichen'}
                        </button>
                        {veroeffentlicht ? null : (
                            <button
                                type="button"
                                className="btn"
                                disabled={form.processing}
                                onClick={() => speichern(false)}
                            >
                                Als Entwurf speichern
                            </button>
                        )}
                    </div>
                </form>
            )}
        </>
    );
}
