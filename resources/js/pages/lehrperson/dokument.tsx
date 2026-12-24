import { Button, Card, buttonClasses } from '@eduksx/ui';
import { Head, Link, router } from '@inertiajs/react';
import Rueckfrage from '@/components/rueckfrage';
import { Fakten, Kopf, Stand } from '@/components/bausteine';
import { frist, zeitpunkt } from '@/lib/anzeige';

export default function Dokument({
    dokument: d,
    anfragen,
}: {
    dokument: {
        id: string;
        titel: string;
        beschreibung: string | null;
        frist: string | null;
        datei: string;
        alle: boolean;
        pruefsumme: string;
    };
    anfragen: {
        id: string;
        kind: string;
        klasse: string | null;
        status: string;
        statusText: string;
        erreichbar: boolean;
        gesperrt: number;
        antworten: { name: string; entscheid: string; am: string }[];
    }[];
}) {
    const adresse = `/lehrperson/dokumente/${d.id}`;
    const offen = anfragen.filter((a) => a.status === 'open').length;
    return (
        <>
            <Head title={d.titel} />
            <Link href="/lehrperson/dokumente" className="textlink">
                Alle Dokumente
            </Link>
            <Kopf
                titel={d.titel}
                unter={
                    offen
                        ? `${offen} von ${anfragen.length} noch offen`
                        : 'Alle Antworten sind da'
                }
                aktionen={
                    offen ? (
                        <>
                            <Button
                                size="lg"
                                onClick={() =>
                                    router.post(
                                        `${adresse}/erinnern`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Erinnern
                            </Button>
                            <Rueckfrage
                                variant="destructive"
                                size="lg"
                                frage="Offene Anfragen zurückziehen?"
                                folge="Bereits geleistete Unterschriften bleiben."
                                knopf="Zurückziehen"
                                tun={() =>
                                    router.post(
                                        `${adresse}/zurueckziehen`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Zurückziehen
                            </Rueckfrage>
                        </>
                    ) : null
                }
            />
            <Card className="mb-4 px-5">
                {d.beschreibung ? (
                    <p className="mb-3 whitespace-pre-line">{d.beschreibung}</p>
                ) : null}
                <Fakten
                    paare={[
                        [
                            'Datei',
                            <a
                                href={`${adresse}/datei`}
                                target="_blank"
                                rel="noopener"
                                className="textlink"
                            >
                                {d.datei}
                            </a>,
                        ],
                        ['Frist', d.frist ? frist(d.frist) : 'keine'],
                        [
                            'Wer unterschreibt',
                            d.alle
                                ? 'alle Sorgeberechtigten'
                                : 'eine sorgeberechtigte Person genügt',
                        ],
                    ]}
                />
            </Card>
            <ul className="liste">
                {anfragen.map((a) => (
                    <li key={a.id} className="eintrag flex-wrap">
                        <div className="text">
                            <div className="titel">{a.kind}</div>
                            {a.antworten.map((x) => (
                                <p key={`${x.name}${x.am}`} className="small">
                                    {`${x.name}: ${x.entscheid === 'signed' ? 'unterschrieben' : 'abgelehnt'}, ${zeitpunkt(x.am)}`}
                                </p>
                            ))}
                            {a.status === 'open' && !a.erreichbar ? (
                                <p className="small fehlertext">
                                    Niemand mit Konto kann unterschreiben. Bitte
                                    auf Papier nachfassen.
                                </p>
                            ) : null}
                            {a.status !== 'withdrawn' && a.gesperrt > 0 ? (
                                <p className="small muted">
                                    {a.gesperrt === 1
                                        ? 'Ein Konto mit Sorgerecht ist gesperrt und zählt nicht mit.'
                                        : `${a.gesperrt} Konten mit Sorgerecht sind gesperrt und zählen nicht mit.`}
                                </p>
                            ) : null}
                        </div>
                        <Stand status={a.status} text={a.statusText} />
                        {a.antworten.length ? (
                            <Link
                                className={buttonClasses({
                                    variant: 'outline',
                                })}
                                href={`${adresse}/nachweis/${a.id}`}
                                aria-label={`Nachweis für ${a.kind}`}
                            >
                                Nachweis
                            </Link>
                        ) : null}
                    </li>
                ))}
            </ul>
        </>
    );
}
