import { Alert, buttonClasses } from '@eduksx/ui';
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
import { anzahl, datum, frist, kindfarbe, zeitraum } from '@/lib/anzeige';
import type { Absenz, Aufgabe, Kind } from '@/types/global';
import { t } from '@/lib/sprache';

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
    sperre,
}: {
    zuErledigen: {
        titel: string;
        kind: string;
        bis: string | null;
        url: string;
    }[];
    kinder: Karte[];
    ungelesen: number;
    /** Tag, an dem das Konto ohne Kind gesperrt wird */
    sperre: string | null;
}) {
    const { auth } = usePage().props;
    const selbst = auth.user?.role === 'student';
    return (
        <>
            <Head title={t('Start')} />
            <h1 className="mb-4">
                {t('Guten Tag, :name', { name: auth.user?.name.split(' ')[0] })}
            </h1>
            {sperre ? (
                <Alert variant="warning" className="mb-4">
                    {t(
                        'Ihr Konto wird am :datum gesperrt, weil kein Kind damit verbunden ist. Brauchen Sie es noch, melden Sie sich bitte vorher bei der Schulverwaltung.',
                        { datum: datum(sperre) },
                    )}
                </Alert>
            ) : null}
            <Einrichten />
            {zuErledigen.length || ungelesen ? (
                <section aria-labelledby="erledigen">
                    <h2 id="erledigen" className="mb-2">
                        {t('Zu erledigen')}
                    </h2>
                    <ul className="liste">
                        {zuErledigen.map((z) => (
                            <li key={z.url}>
                                <Link href={z.url} className="eintrag">
                                    <FileSignature aria-hidden="true" />
                                    <span className="text">
                                        <span className="titel block">
                                            {t(':titel unterschreiben', {
                                                titel: z.titel,
                                            })}
                                        </span>
                                        <span className="small muted">
                                            {[
                                                selbst
                                                    ? ''
                                                    : t('für :kind', {
                                                          kind: z.kind,
                                                      }),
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
                                            t('ungelesene Unterhaltung'),
                                            t('ungelesene Unterhaltungen'),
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
                    {t(
                        'Noch ist kein Kind mit Ihrem Konto verbunden. Bitte wenden Sie sich an die Schulverwaltung.',
                    )}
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
                            <p className="small">
                                {k.klasse ?? t('ohne Klasse')}
                            </p>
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
                                    <li className="small muted">
                                        {t('und :anzahl weitere', {
                                            anzahl: k.weitereAufgaben,
                                        })}
                                    </li>
                                ) : null}
                            </ul>
                        ) : (
                            <p className="muted">
                                {t(
                                    'Keine offenen Aufgaben in den nächsten sieben Tagen.',
                                )}
                            </p>
                        )}
                        {k.darfMelden ? (
                            <Link
                                href={`/kinder/${k.id}/absenzen#melden`}
                                className={buttonClasses({ size: 'lg' })}
                            >
                                <CalendarX aria-hidden="true" />
                                {t('Absenz melden')}
                            </Link>
                        ) : null}
                    </div>
                    <nav
                        className="bereiche"
                        aria-label={t('Bereiche von :vorname', {
                            vorname: k.vorname,
                        })}
                    >
                        <Link href={`/kinder/${k.id}/absenzen`}>
                            <CalendarX aria-hidden="true" />
                            {t('Absenzen')}
                        </Link>
                        <Link href={`/kinder/${k.id}/resultate`}>
                            <ChartNoAxesColumn aria-hidden="true" />
                            {t('Noten')}
                            <Zaehler zahl={k.resultate} was={t('neu')} />
                        </Link>
                        <Link href={`/kinder/${k.id}/journal`}>
                            <NotebookPen aria-hidden="true" />
                            {t('Journal')}
                            <Zaehler zahl={k.journal} was={t('neu')} />
                        </Link>
                        <Link href={`/kinder/${k.id}/aufgaben`}>
                            <ClipboardList aria-hidden="true" />
                            {t('Aufgaben')}
                        </Link>
                    </nav>
                </section>
            ))}
        </>
    );
}
