import { Button, Card, buttonClasses } from '@eduksx/ui';
import { Head, Link, router, useForm } from '@inertiajs/react';
import Rueckfrage from '@/components/rueckfrage';
import { useState } from 'react';
import { Badge, Kopf, Leer } from '@/components/bausteine';
import { Auswahl, Eingabe, Haken } from '@/components/formular';
import { datum } from '@/lib/anzeige';

type Beziehung = {
    id: string;
    user_id: string;
    relation: string;
    can_view: boolean;
    can_act: boolean;
    ends_on: string | null;
    name: string;
    beziehung: string;
};
type Person = {
    id: string;
    first_name: string;
    last_name: string;
    school_class_id: string | null;
    user_id: string | null;
    is_active: boolean;
    of_age_on: string;
    klasse: string | null;
    konto: string | null;
    volljaehrig: boolean;
    beziehungen: Beziehung[];
};
type Konto = { id: string; name: string; email: string };
type Listen = {
    klassen: { id: string; name: string }[];
    erwachsene: Konto[];
    konten: Konto[];
    arten: Record<string, string>;
};

const kontotext = (k: Konto): [string, string] => [
    k.id,
    `${k.name} (${k.email})`,
];

export default function Lernende({
    q,
    klasse,
    seite,
    mehr,
    lernende,
    ...listen
}: {
    q: string;
    klasse: string | null;
    seite: number;
    mehr: boolean;
    lernende: Person[];
} & Listen) {
    const [offen, setOffen] = useState<string | null>(null);
    const [suche, setSuche] = useState(q);
    const [inKlasse, setInKlasse] = useState(klasse ?? '');
    const person = lernende.find((l) => l.id === offen);
    const adresse = (s: number) =>
        `/admin/lernende?${new URLSearchParams({ q, klasse: klasse ?? '', seite: String(s) }).toString()}`;
    return (
        <>
            <Head title="Lernende" />
            <Kopf
                titel="Lernende"
                unter="Wer darf was: Auskunft und Sorgerecht sind getrennt eingestellt."
                aktionen={
                    <>
                        <Link
                            href="/admin/lernende/import"
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                        >
                            Aus CSV importieren
                        </Link>
                        <Button size="lg" onClick={() => setOffen('neu')}>
                            Lernende Person anlegen
                        </Button>
                    </>
                }
            />
            {offen === 'neu' || person ? (
                <Formular
                    key={offen}
                    person={person}
                    listen={listen}
                    fertig={() => setOffen(null)}
                />
            ) : null}
            <form
                className="formzeile mb-4"
                role="search"
                onSubmit={(e) => {
                    e.preventDefault();
                    router.get('/admin/lernende', {
                        q: suche,
                        klasse: inKlasse,
                    });
                }}
            >
                <Eingabe
                    type="search"
                    name="Name"
                    wert={suche}
                    aendern={setSuche}
                />
                <Auswahl
                    name="Klasse"
                    wert={inKlasse}
                    aendern={setInKlasse}
                    leer="alle Klassen"
                    optionen={listen.klassen.map((k) => [k.id, k.name])}
                />
                <Button type="submit" variant="outline" size="lg">
                    Suchen
                </Button>
            </form>
            {lernende.length ? (
                <ul className="liste">
                    {lernende.map((l) => (
                        <li key={l.id} className="eintrag flex-wrap">
                            <div className="text">
                                <div className="titel">{`${l.last_name} ${l.first_name}`}</div>
                                <p className="small muted">
                                    {[
                                        l.klasse ?? 'ohne Klasse',
                                        l.volljaehrig ? 'volljährig' : '',
                                        l.konto ? 'eigenes Konto' : '',
                                        ...l.beziehungen.map(
                                            (b) =>
                                                `${b.name} (${b.can_act ? 'Sorgerecht' : b.can_view ? 'nur Auskunft' : 'kein Zugriff'})`,
                                        ),
                                    ]
                                        .filter(Boolean)
                                        .join(', ')}
                                </p>
                            </div>
                            {l.is_active ? null : (
                                <Badge
                                    cls="neutral"
                                    sym="○"
                                    text="ausgetreten"
                                />
                            )}
                            {l.beziehungen.length || l.konto ? null : (
                                <Badge
                                    cls="warnung"
                                    sym="!"
                                    text="niemand erreichbar"
                                />
                            )}
                            <Button
                                variant="outline"
                                aria-label={`${l.first_name} ${l.last_name} bearbeiten`}
                                onClick={() => {
                                    setOffen(l.id);
                                    window.scrollTo({ top: 0 });
                                }}
                            >
                                Bearbeiten
                            </Button>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>Niemand gefunden.</Leer>
            )}
            {seite > 1 || mehr ? (
                <nav className="aktionen" aria-label="Seiten">
                    {seite > 1 ? (
                        <Link
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                            href={adresse(seite - 1)}
                        >
                            Zurück
                        </Link>
                    ) : null}
                    {mehr ? (
                        <Link
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                            href={adresse(seite + 1)}
                        >
                            Weiter
                        </Link>
                    ) : null}
                </nav>
            ) : null}
        </>
    );
}

function Formular({
    person: p,
    listen,
    fertig,
}: {
    person?: Person;
    listen: Listen;
    fertig: () => void;
}) {
    const form = useForm({
        first_name: p?.first_name ?? '',
        last_name: p?.last_name ?? '',
        school_class_id: p?.school_class_id ?? '',
        user_id: p?.user_id ?? '',
        of_age_on: p?.of_age_on ?? '',
        is_active: p?.is_active ?? true,
    });
    return (
        <Card className="mb-4 px-5">
            <h2>
                {p ? `${p.first_name} ${p.last_name}` : 'Neue lernende Person'}
            </h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    if (p) {
                        form.put(`/admin/lernende/${p.id}`, {
                            preserveScroll: true,
                        });
                    } else {
                        form.post('/admin/lernende', {
                            preserveScroll: true,
                            onSuccess: fertig,
                        });
                    }
                }}
            >
                <div className="zeile">
                    <Eingabe
                        name="Vorname"
                        wert={form.data.first_name}
                        aendern={(w) => form.setData('first_name', w)}
                        fehler={form.errors.first_name}
                    />
                    <Eingabe
                        name="Nachname"
                        wert={form.data.last_name}
                        aendern={(w) => form.setData('last_name', w)}
                        fehler={form.errors.last_name}
                    />
                    <Auswahl
                        name="Klasse"
                        wert={form.data.school_class_id}
                        aendern={(w) => form.setData('school_class_id', w)}
                        fehler={form.errors.school_class_id}
                        leer="ohne Klasse"
                        optionen={listen.klassen.map((k) => [k.id, k.name])}
                    />
                    <Auswahl
                        name="Eigenes Konto"
                        wert={form.data.user_id}
                        aendern={(w) => form.setData('user_id', w)}
                        fehler={form.errors.user_id}
                        leer="keines"
                        optionen={listen.konten.map(kontotext)}
                    />
                    <Eingabe
                        type="date"
                        name="Volljährig ab"
                        hinweis="Ab dann entscheidet die Person selbst, die Eltern sehen nichts mehr."
                        wert={form.data.of_age_on}
                        aendern={(w) => form.setData('of_age_on', w)}
                        fehler={form.errors.of_age_on}
                    />
                </div>
                <Haken
                    name="besucht die Schule"
                    an={form.data.is_active}
                    aendern={(an) => form.setData('is_active', an)}
                />
                <div className="aktionen">
                    <Button type="submit" size="lg" disabled={form.processing}>
                        Speichern
                    </Button>
                    <Button variant="outline" size="lg" onClick={fertig}>
                        {p ? 'Schliessen' : 'Abbrechen'}
                    </Button>
                </div>
            </form>
            {p ? (
                <>
                    <h3 className="mt-6 mb-2">Bezugspersonen</h3>
                    {p.beziehungen.map((b) => (
                        <BeziehungForm
                            key={b.id}
                            person={p}
                            beziehung={b}
                            listen={listen}
                        />
                    ))}
                    <BeziehungForm
                        key={`neu-${p.beziehungen.length}`}
                        person={p}
                        listen={listen}
                    />
                </>
            ) : (
                <p className="small muted mt-3">
                    Bezugspersonen lassen sich nach dem Speichern verbinden.
                </p>
            )}
        </Card>
    );
}

function BeziehungForm({
    person,
    beziehung: b,
    listen,
}: {
    person: Person;
    beziehung?: Beziehung;
    listen: Listen;
}) {
    const form = useForm({
        user_id: b?.user_id ?? '',
        relation: b?.relation ?? Object.keys(listen.arten)[0],
        can_view: b?.can_view ?? true,
        can_act: b?.can_act ?? true,
        ends_on: b?.ends_on ?? '',
    });
    const adresse = `/admin/lernende/${person.id}/beziehungen`;
    const frei = listen.erwachsene.filter(
        (k) => !person.beziehungen.some((x) => x.user_id === k.id),
    );
    if (!b && frei.length === 0) {
        return (
            <p className="small muted">
                Weitere Bezugspersonen zuerst unter Konten anlegen.
            </p>
        );
    }
    return (
        <form
            className="formular mb-3 rounded-lg border p-3"
            aria-label={b ? b.name : 'Bezugsperson verbinden'}
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                form.put(adresse, { preserveScroll: true });
            }}
        >
            {b ? (
                <p>
                    <strong>{b.name}</strong>
                    {b.ends_on ? (
                        <span className="small muted">{`, bis ${datum(b.ends_on)}`}</span>
                    ) : null}
                </p>
            ) : (
                <Auswahl
                    name="Bezugsperson verbinden"
                    wert={form.data.user_id}
                    aendern={(w) => form.setData('user_id', w)}
                    fehler={form.errors.user_id}
                    leer="bitte wählen"
                    optionen={frei.map(kontotext)}
                />
            )}
            <div className="zeile">
                <Auswahl
                    name="Beziehung"
                    wert={form.data.relation}
                    aendern={(w) => form.setData('relation', w)}
                    fehler={form.errors.relation}
                    optionen={Object.entries(listen.arten)}
                />
                <Eingabe
                    type="date"
                    name="Gilt bis (freiwillig)"
                    wert={form.data.ends_on}
                    aendern={(w) => form.setData('ends_on', w)}
                    fehler={form.errors.ends_on}
                />
            </div>
            <div>
                <Haken
                    name="Auskunft: sieht Noten, Journal, Absenzen und Aufgaben"
                    an={form.data.can_view}
                    aendern={(an) =>
                        form.setData({
                            ...form.data,
                            can_view: an,
                            can_act: an && form.data.can_act,
                        })
                    }
                />
                <Haken
                    name="Sorgerecht: meldet Absenzen und unterschreibt"
                    an={form.data.can_act}
                    gesperrt={!form.data.can_view}
                    aendern={(an) => form.setData('can_act', an)}
                />
            </div>
            {form.errors.can_act ? (
                <p className="fehlertext" role="alert">
                    {form.errors.can_act}
                </p>
            ) : null}
            <div className="aktionen">
                <Button
                    type="submit"
                    variant="outline"
                    size="lg"
                    disabled={form.processing || form.data.user_id === ''}
                >
                    {b ? 'Rechte speichern' : 'Verbinden'}
                </Button>
                {b ? (
                    <Rueckfrage
                        variant="destructive"
                        size="lg"
                        frage={`${b.name} von ${person.first_name} trennen?`}
                        folge="Der Zugang zu diesem Kind endet sofort."
                        knopf="Trennen"
                        tun={() =>
                            router.delete(`${adresse}/${b.id}`, {
                                preserveScroll: true,
                            })
                        }
                    >
                        Trennen
                    </Rueckfrage>
                ) : null}
            </div>
        </form>
    );
}
