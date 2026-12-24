import { buttonClasses } from '@eduksx/ui';
import {
    CalendarX,
    ChartNoAxesColumn,
    ChevronRight,
    ClipboardList,
    FileSignature,
    MessageCircle,
    NotebookPen,
} from '@eduksx/ui/lucide';
import { Head, Link, usePage } from '@inertiajs/react';
import { Kindmarke, Leer, Stand, Zaehler } from '@/components/bausteine';
import Einrichten from '@/components/einrichten';
import { anzahl, frist, kindfarbe, zeitraum } from '@/lib/anzeige';
import type { Absenz, Aufgabe, Kind } from '@/types/global';

type Karte = Kind & {
    darfMelden: boolean;
    resultate: number;
    journal: number;
    aufgaben: Aufgabe[];
    weitereAufgaben: number;
    absenz: Absenz | null;
};

export default function Start({
    zuErledigen,
    kinder,
    ungelesen,
}: {
    zuErledigen: {
        titel: string;
        kind: string;
        bis: string | null;
        url: string;
    }[];
    kinder: Karte[];
    ungelesen: number;
}) {
    const { auth } = usePage().props;
    const selbst = auth.user?.role === 'student';
    return (
        <>
            <Head title="Start" />
            <h1 className="mb-4">{`Guten Tag, ${auth.user?.name.split(' ')[0]}`}</h1>
            <Einrichten />
            {zuErledigen.length || ungelesen ? (
                <section aria-labelledby="erledigen">
                    <h2 id="erledigen" className="mb-2">
                        Zu erledigen
                    </h2>
                    <ul className="liste">
                        {zuErledigen.map((z) => (
                            <li key={z.url}>
                                <Link href={z.url} className="eintrag">
                                    <FileSignature aria-hidden="true" />
                                    <span className="text">
                                        <span className="titel block">{`${z.titel} unterschreiben`}</span>
                                        <span className="small muted">
                                            {[
                                                selbst ? '' : `für ${z.kind}`,
                                                z.bis ? frist(z.bis) : '',
                                            ]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </span>
                                    </span>
                                    <ChevronRight aria-hidden="true" />
                                </Link>
                            </li>
                        ))}
                        {ungelesen ? (
                            <li>
                                <Link href="/nachrichten" className="eintrag">
                                    <MessageCircle aria-hidden="true" />
                                    <span className="text titel">
                                        {anzahl(
                                            ungelesen,
                                            'ungelesene Unterhaltung',
                                            'ungelesene Unterhaltungen',
                                        )}
                                    </span>
                                    <ChevronRight aria-hidden="true" />
                                </Link>
                            </li>
                        ) : null}
                    </ul>
                </section>
            ) : null}
            {kinder.length ? null : (
                <Leer>
                    Noch ist kein Kind mit Ihrem Konto verbunden. Bitte wenden
                    Sie sich an die Schulverwaltung.
                </Leer>
            )}
            {kinder.map((k) => (
                <section
                    key={k.id}
                    className={`kindkarte ${kindfarbe(k.id)}`}
                    aria-labelledby={`kind-${k.id}`}
                >
                    <header>
                        <Kindmarke id={k.id} name={k.vorname} />
                        <div className="min-w-0 flex-1">
                            <h2 id={`kind-${k.id}`}>{k.name}</h2>
                            <p className="small">{k.klasse ?? 'ohne Klasse'}</p>
                        </div>
                    </header>
                    <div className="grid gap-3 p-4">
                        {k.absenz ? (
                            <p>
                                <strong>{`${k.absenz.artText}, ${zeitraum(k.absenz.von, k.absenz.bis)}`}</strong>{' '}
                                <Stand
                                    status={k.absenz.status}
                                    text={k.absenz.statusText}
                                />
                            </p>
                        ) : null}
                        {k.aufgaben.length ? (
                            <ul className="grid gap-1">
                                {k.aufgaben.map((a) => (
                                    <li key={a.id}>
                                        <span className="font-medium">
                                            {a.fach}:
                                        </span>{' '}
                                        {a.titel}{' '}
                                        <span className="small muted">
                                            {frist(a.bis)}
                                        </span>
                                    </li>
                                ))}
                                {k.weitereAufgaben ? (
                                    <li className="small muted">{`und ${k.weitereAufgaben} weitere`}</li>
                                ) : null}
                            </ul>
                        ) : (
                            <p className="muted">
                                Keine offenen Aufgaben in den nächsten sieben
                                Tagen.
                            </p>
                        )}
                        {k.darfMelden ? (
                            <Link
                                href={`/kinder/${k.id}/absenzen#melden`}
                                className={buttonClasses({ size: 'lg' })}
                            >
                                <CalendarX aria-hidden="true" />
                                Absenz melden
                            </Link>
                        ) : null}
                    </div>
                    <nav
                        className="bereiche"
                        aria-label={`Bereiche von ${k.vorname}`}
                    >
                        <Link href={`/kinder/${k.id}/absenzen`}>
                            <CalendarX aria-hidden="true" />
                            Absenzen
                        </Link>
                        <Link href={`/kinder/${k.id}/resultate`}>
                            <ChartNoAxesColumn aria-hidden="true" />
                            Noten
                            <Zaehler zahl={k.resultate} was="neu" />
                        </Link>
                        <Link href={`/kinder/${k.id}/journal`}>
                            <NotebookPen aria-hidden="true" />
                            Journal
                            <Zaehler zahl={k.journal} was="neu" />
                        </Link>
                        <Link href={`/kinder/${k.id}/aufgaben`}>
                            <ClipboardList aria-hidden="true" />
                            Aufgaben
                        </Link>
                    </nav>
                </section>
            ))}
        </>
    );
}
