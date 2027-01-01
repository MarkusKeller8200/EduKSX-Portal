import { Alert, Button } from '@eduksx/ui';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/bausteine';
import Rueckfrage from '@/components/rueckfrage';
import { frist, termintag, uhrzeit } from '@/lib/anzeige';
import { t } from '@/lib/sprache';

type Moeglichkeit = {
    id: string;
    /** Umfrage: Text der Antwort */
    text: string | null;
    /** Termin: Beginn und Ende in der Ortszeit der Schule */
    von: string | null;
    bis: string | null;
};

type Kopfdaten = { art: string; bis: string; offen: boolean };

export type Frage = Kopfdaten & {
    optionen: Moeglichkeit[];
    personen: { id: string; name: string; antwort: string | null }[];
};

export type Auswertungsdaten = Kopfdaten & {
    optionen: (Moeglichkeit & {
        /** Ohne Namen: nicht mehr in der Klasse */
        antworten: { id: string; name: string | null }[];
    })[];
    ausstehend: string[];
    /** Unterrichtet die Klasse noch: beenden und freigeben */
    darf: boolean;
};

const zeit = (o: Moeglichkeit) =>
    o.von && o.bis ? `${uhrzeit(o.von)} – ${uhrzeit(o.bis)}` : '';

/** Termine nach Tag, Antworten einer Umfrage in einer Gruppe ohne Titel */
function gruppen<T extends Moeglichkeit>(optionen: T[]): [string, T[]][] {
    const tage = new Map<string, T[]>();
    for (const o of optionen) {
        const tag = o.von ? termintag(o.von) : '';
        tage.set(tag, [...(tage.get(tag) ?? []), o]);
    }
    return [...tage];
}

/** Eltern und Lernende: antworten mit einem Tippen, je Kind */
export function Antworten({
    adresse,
    frage,
}: {
    adresse: string;
    frage: Frage;
}) {
    const fehler = usePage().props.errors as Record<string, string | undefined>;
    const [sendet, setSendet] = useState(false);
    const termin = frage.art === 'appointment';
    const senden = (person: string, auswahl: string | null) =>
        router.put(
            `${adresse}/umfrage`,
            { person, auswahl },
            {
                preserveScroll: true,
                onStart: () => setSendet(true),
                onFinish: () => setSendet(false),
            },
        );
    const gewaehlt = frage.personen.flatMap((p) => p.antwort ?? []);
    return (
        <section className="umfrage" aria-label={t('Ihre Antwort')}>
            <h2 className="titel">
                {termin ? t('Termin wählen') : t('Ihre Antwort')}
            </h2>
            <p className="small muted">
                {frage.offen
                    ? t('Antwort möglich :frist.', { frist: frist(frage.bis) })
                    : t(
                          'Die Frist ist vorbei. Ihre Antwort lässt sich nicht mehr ändern.',
                      )}{' '}
                {t('Ihre Antwort sieht nur die Lehrperson.')}
            </p>
            {fehler.antwort ? (
                <Alert variant="destructive" announce>
                    {fehler.antwort}
                </Alert>
            ) : null}
            {frage.personen.length === 0 ? (
                <p>{t('Sie können hier nur lesen.')}</p>
            ) : null}
            {frage.personen.map((p) => {
                const eigene = frage.optionen.find((o) => o.id === p.antwort);
                // Was für ein Geschwister gebucht ist, steht nicht mehr zur Wahl
                const wahl = frage.optionen.filter(
                    (o) =>
                        !termin ||
                        o.id === p.antwort ||
                        !gewaehlt.includes(o.id),
                );
                return (
                    <fieldset key={p.id}>
                        <legend className="font-medium">{p.name}</legend>
                        <p className="small" role="status">
                            {eigene ? (
                                <Badge
                                    cls="erfolg"
                                    sym="✓"
                                    text={
                                        eigene.von
                                            ? `${termintag(eigene.von)}, ${zeit(eigene)}`
                                            : eigene.text
                                    }
                                />
                            ) : termin ? (
                                t('Noch kein Termin gewählt')
                            ) : (
                                t('Noch keine Antwort')
                            )}
                        </p>
                        {frage.offen ? (
                            <>
                                {termin && wahl.length === 0 ? (
                                    <p>{t('Zurzeit ist kein Termin frei.')}</p>
                                ) : null}
                                {gruppen(wahl).map(([tag, optionen]) => (
                                    <div key={tag}>
                                        {tag ? (
                                            <h3 className="small muted">
                                                {tag}
                                            </h3>
                                        ) : null}
                                        <div className="aktionen">
                                            {optionen.map((o) => (
                                                <Button
                                                    key={o.id}
                                                    size="lg"
                                                    variant={
                                                        o.id === p.antwort
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                    aria-pressed={
                                                        o.id === p.antwort
                                                    }
                                                    aria-label={
                                                        o.von
                                                            ? `${tag}, ${zeit(o)}`
                                                            : undefined
                                                    }
                                                    disabled={sendet}
                                                    onClick={() =>
                                                        o.id === p.antwort
                                                            ? undefined
                                                            : senden(p.id, o.id)
                                                    }
                                                >
                                                    {o.text ?? zeit(o)}
                                                </Button>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                                {eigene ? (
                                    <Button
                                        variant="ghost"
                                        disabled={sendet}
                                        onClick={() => senden(p.id, null)}
                                    >
                                        {termin
                                            ? t('Termin absagen')
                                            : t('Antwort zurücknehmen')}
                                    </Button>
                                ) : null}
                            </>
                        ) : null}
                    </fieldset>
                );
            })}
        </section>
    );
}

/** Lehrperson: wer was geantwortet hat */
export function Auswertung({
    adresse,
    daten,
}: {
    adresse: string;
    daten: Auswertungsdaten;
}) {
    const termin = daten.art === 'appointment';
    return (
        <section className="umfrage" aria-label="Auswertung">
            <h2 className="titel">{termin ? 'Termine' : 'Umfrage'}</h2>
            <p className="small muted">
                {daten.offen
                    ? `Läuft ${frist(daten.bis)}. Eltern und Lernende sehen nur die eigene Antwort.`
                    : 'Beendet. Antworten lassen sich nicht mehr ändern.'}
            </p>
            {gruppen(daten.optionen).map(([tag, optionen]) => (
                <div key={tag}>
                    {tag ? <h3 className="small muted">{tag}</h3> : null}
                    <dl className="fakten">
                        {optionen.map((o) => (
                            <div key={o.id} className="contents">
                                <dt>
                                    {termin
                                        ? zeit(o)
                                        : `${o.text}: ${o.antworten.length}`}
                                </dt>
                                <dd>
                                    {o.antworten.length === 0
                                        ? termin
                                            ? 'frei'
                                            : 'niemand'
                                        : termin
                                          ? o.antworten.map((a) => (
                                                <span
                                                    key={a.id}
                                                    className="flex flex-wrap items-center gap-2"
                                                >
                                                    {a.name ??
                                                        'nicht mehr in der Klasse'}
                                                    {daten.darf ? (
                                                        <Rueckfrage
                                                            variant="ghost"
                                                            frage="Diesen Termin freigeben?"
                                                            folge="Die Person erhält eine Mitteilung, aber keinen Grund. Schreiben Sie ihr dazu eine Nachricht."
                                                            knopf="Freigeben"
                                                            aria-label={`Termin ${zeit(o)} freigeben`}
                                                            tun={() =>
                                                                router.delete(
                                                                    `${adresse}/umfrage/${a.id}`,
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            Freigeben
                                                        </Rueckfrage>
                                                    ) : null}
                                                </span>
                                            ))
                                          : o.antworten
                                                .map(
                                                    (a) =>
                                                        a.name ??
                                                        'nicht mehr in der Klasse',
                                                )
                                                .join(', ')}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </div>
            ))}
            <p className="small">
                {daten.ausstehend.length
                    ? `Ohne Antwort (${daten.ausstehend.length}): ${daten.ausstehend.join(', ')}`
                    : 'Alle haben geantwortet.'}
            </p>
            {daten.offen && daten.darf ? (
                <Rueckfrage
                    variant="outline"
                    className="justify-self-start"
                    frage={
                        termin ? 'Buchung jetzt beenden?' : 'Umfrage beenden?'
                    }
                    folge="Danach lässt sich keine Antwort mehr geben oder ändern. Das lässt sich nicht rückgängig machen."
                    knopf="Beenden"
                    tun={() =>
                        router.post(
                            `${adresse}/umfrage/beenden`,
                            {},
                            { preserveScroll: true },
                        )
                    }
                >
                    Vorzeitig beenden
                </Rueckfrage>
            ) : null}
        </section>
    );
}
