import { Alert, Button, Input, buttonClasses } from '@eduksx/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Badge, Fakten, Kopf } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { anzahl } from '@/lib/anzeige';

type Eintrag = {
    zeile: number;
    name: string;
    art: string;
    angaben: string[];
    /** Öffnet jemandem mehr Zugang als bisher */
    warnung: boolean;
};
type Meldung = { zeile: number; grund: string };
type Vorschau = {
    klassen: Eintrag[];
    lernende: Eintrag[];
    konten: Eintrag[];
    beziehungen: Eintrag[];
    gleich: number;
    fehler: Meldung[];
    hinweise: Meldung[];
    pruefsumme: string;
};

export default function Import({
    vorschau,
    spalten,
}: {
    vorschau: Vorschau | null;
    spalten: string[];
}) {
    const form = useForm({ datei: null as File | null, pruefsumme: '' });
    const fehler = form.errors as Record<string, string | undefined>;
    const senden = (pruefsumme: string) => {
        form.transform((d) => ({ ...d, pruefsumme }));
        form.post('/admin/lernende/import', {
            forceFormData: true,
            preserveScroll: pruefsumme !== '',
        });
    };
    const neues = vorschau
        ? vorschau.klassen.length +
          vorschau.lernende.length +
          vorschau.konten.length +
          vorschau.beziehungen.length
        : 0;
    return (
        <>
            <Head title="Import aus CSV" />
            <Link href="/admin/lernende">Alle Lernenden</Link>
            <Kopf
                titel="Import aus CSV"
                unter="Klassen, Lernende, Eltern und Beziehungen. Zuerst sehen Sie, was sich ändert, erst danach wird gespeichert."
                aktionen={
                    <a
                        href="/vorlagen/lernende-import.csv"
                        download
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                        })}
                    >
                        Vorlage herunterladen
                    </a>
                }
            />
            <details className="mb-4">
                <summary>So füllen Sie die Datei aus</summary>
                <ul>
                    <li>
                        Eine Zeile je Kind und Elternteil. Hat ein Kind zwei
                        Elternteile, steht es in zwei Zeilen mit demselben
                        Schlüssel.
                    </li>
                    <li>
                        Der Schlüssel ist eine eindeutige Kennung aus Ihrer
                        Schulverwaltung. Daran erkennt das Portal das Kind beim
                        nächsten Import wieder.
                    </li>
                    <li>
                        Auskunftsrecht und Sorgerecht sind «ja» oder «nein».
                        Leer gilt als Fehler, damit niemand ohne Absicht Zugang
                        erhält.
                    </li>
                    <li>
                        Wer in der Datei fehlt, bleibt im Portal unverändert.
                        Der Import löscht und sperrt nichts.
                    </li>
                    <li>Lehrpersonen teilen Sie unter «Klassen» zu.</li>
                </ul>
                <p className="small muted">Spalten: {spalten.join(', ')}</p>
            </details>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    senden('');
                }}
            >
                <Feld
                    name="CSV-Datei"
                    fehler={fehler.datei}
                    hinweis="Bis 2 MB und 3000 Zeilen. Das Portal bewahrt die Datei nicht auf."
                >
                    {(m) => (
                        <Input
                            {...m}
                            type="file"
                            accept=".csv,text/csv"
                            onChange={(e) =>
                                form.setData(
                                    'datei',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                    )}
                </Feld>
                <Button
                    type="submit"
                    size="lg"
                    variant={vorschau ? 'outline' : 'default'}
                    disabled={form.processing || !form.data.datei}
                >
                    {vorschau ? 'Vorschau neu erstellen' : 'Vorschau anzeigen'}
                </Button>
            </form>
            {vorschau ? (
                <section aria-label="Vorschau" className="mt-6 grid gap-4">
                    <h2 className="titel">Vorschau</h2>
                    <Meldungen
                        titel={`${anzahl(vorschau.fehler.length, 'Fehler', 'Fehler')}. Es wird nichts übernommen.`}
                        ton="destructive"
                        meldungen={vorschau.fehler}
                    />
                    <Meldungen
                        titel="Bitte prüfen"
                        ton="warning"
                        meldungen={vorschau.hinweise}
                    />
                    <Fakten
                        paare={[
                            ['Klassen', zahlen(vorschau.klassen)],
                            ['Lernende', zahlen(vorschau.lernende)],
                            ['Konten', zahlen(vorschau.konten)],
                            ['Beziehungen', zahlen(vorschau.beziehungen)],
                            ['Unverändert', vorschau.gleich],
                        ]}
                    />
                    {vorschau.fehler.length === 0 ? (
                        <>
                            <Liste titel="Klassen" was={vorschau.klassen} />
                            <Liste titel="Lernende" was={vorschau.lernende} />
                            <Liste titel="Konten" was={vorschau.konten} />
                            <Liste
                                titel="Beziehungen"
                                was={vorschau.beziehungen}
                            />
                            {neues ? (
                                <div className="aktionen">
                                    <Button
                                        size="lg"
                                        disabled={
                                            form.processing || !form.data.datei
                                        }
                                        onClick={() =>
                                            senden(vorschau.pruefsumme)
                                        }
                                    >
                                        Jetzt übernehmen
                                    </Button>
                                </div>
                            ) : (
                                <Alert>
                                    Alles ist schon so im Portal. Es gibt nichts
                                    zu übernehmen.
                                </Alert>
                            )}
                        </>
                    ) : null}
                </section>
            ) : null}
        </>
    );
}

function zahlen(was: Eintrag[]): string {
    const neu = was.filter((e) => e.art === 'neu').length;
    return `${neu} neu, ${was.length - neu} geändert`;
}

function Meldungen({
    titel,
    ton,
    meldungen,
}: {
    titel: string;
    ton: 'destructive' | 'warning';
    meldungen: Meldung[];
}) {
    return meldungen.length ? (
        <Alert variant={ton} title={titel} announce>
            <ul>
                {meldungen.slice(0, 100).map((m) => (
                    <li key={`${m.zeile} ${m.grund}`}>
                        Zeile {m.zeile}: {m.grund}
                    </li>
                ))}
            </ul>
            {meldungen.length > 100 ? (
                <p>und {meldungen.length - 100} weitere</p>
            ) : null}
        </Alert>
    ) : null;
}

/** Änderungen, die mehr Zugang geben, stehen zuoberst. */
function Liste({ titel, was }: { titel: string; was: Eintrag[] }) {
    if (was.length === 0) {
        return null;
    }
    const sortiert = [
        ...was.filter((e) => e.warnung),
        ...was.filter((e) => !e.warnung && e.art !== 'neu'),
        ...was.filter((e) => !e.warnung && e.art === 'neu'),
    ];
    return (
        <details open={was.length <= 30 || was.some((e) => e.warnung)}>
            <summary>
                {titel} ({was.length})
            </summary>
            <ul className="liste">
                {sortiert.map((e) => (
                    <li key={`${e.zeile} ${e.name}`} className="eintrag">
                        <div className="text">
                            <div className="titel">{e.name}</div>
                            <p className="small muted">
                                {[`Zeile ${e.zeile}`, ...e.angaben].join(', ')}
                            </p>
                        </div>
                        {e.warnung ? (
                            <Badge cls="warnung" sym="!" text="mehr Zugang" />
                        ) : null}
                        <Badge
                            cls={e.art === 'neu' ? 'erfolg' : 'info'}
                            sym={e.art === 'neu' ? '+' : '•'}
                            text={e.art}
                        />
                    </li>
                ))}
            </ul>
        </details>
    );
}
