import { Card, buttonClasses } from '@eduksx/ui';
import {
    CalendarX,
    ChartNoAxesColumn,
    ChevronRight,
    ClipboardList,
    FileSignature,
    GraduationCap,
    MessageCircle,
    NotebookPen,
} from '@eduksx/ui/lucide';
import { Head, Link } from '@inertiajs/react';
import { Kennzahl, Kopf, Leer } from '@/components/bausteine';
import { anzahl } from '@/lib/anzeige';

export default function Start({
    klassen,
    absenzen,
    heute,
    ungelesen,
}: {
    klassen: { id: string; name: string; lernende: number }[];
    absenzen: number;
    heute: { name: string; klasse: string | null; teil: string }[];
    ungelesen: number;
}) {
    return (
        <>
            <Head title="Start" />
            <Kopf titel="Heute" />
            <div className="mb-6 grid gap-3 sm:grid-cols-2">
                <Kennzahl
                    href="/lehrperson/absenzen"
                    titel="Absenzen zu bestätigen"
                    zahl={absenzen}
                    unter={absenzen ? 'warten auf Antwort' : 'alles erledigt'}
                />
                <Kennzahl
                    href="/nachrichten"
                    titel="Ungelesene Unterhaltungen"
                    zahl={ungelesen}
                    unter="von Eltern und Lernenden"
                />
            </div>
            <Card className="mb-4 px-5">
                <h2>Heute abwesend</h2>
                {heute.length ? (
                    <ul className="grid gap-1">
                        {heute.map((h) => (
                            <li key={`${h.name}${h.teil}`}>
                                <strong>{h.name}</strong>
                                {`, ${[h.klasse, h.teil].filter(Boolean).join(', ')}`}
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="muted">Niemand gemeldet.</p>
                )}
            </Card>
            <h2 className="mt-6 mb-2">Schnell zu</h2>
            <nav className="grid gap-3 sm:grid-cols-2" aria-label="Schnell zu">
                {(
                    [
                        ['/lehrperson/resultate', 'Noten', ChartNoAxesColumn],
                        ['/lehrperson/journal', 'Journal', NotebookPen],
                        ['/lehrperson/aufgaben', 'Aufgabe', ClipboardList],
                        [
                            '/lehrperson/dokumente',
                            'Dokument zum Unterschreiben',
                            FileSignature,
                        ],
                        [
                            '/nachrichten/neu',
                            'Nachricht an die Klasse',
                            MessageCircle,
                        ],
                        [
                            '/lehrperson/absenzen?stand=alle',
                            'Alle Absenzen',
                            CalendarX,
                        ],
                    ] as const
                ).map(([adresse, titel, Symbol]) => (
                    <Link
                        key={adresse}
                        href={adresse}
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                            className: 'justify-start',
                        })}
                    >
                        <Symbol aria-hidden="true" />
                        {titel}
                    </Link>
                ))}
            </nav>
            <h2 className="mt-6 mb-2">Meine Klassen</h2>
            {klassen.length ? (
                <ul className="liste">
                    {klassen.map((k) => (
                        <li key={k.id}>
                            <Link
                                href={`/lehrperson/klassen/${k.id}`}
                                className="eintrag"
                            >
                                <GraduationCap aria-hidden="true" />
                                <span className="text">
                                    <span className="titel block">
                                        {k.name}
                                    </span>
                                    <span className="small muted">
                                        {anzahl(
                                            k.lernende,
                                            'lernende Person',
                                            'Lernende',
                                        )}
                                    </span>
                                </span>
                                <ChevronRight aria-hidden="true" />
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>
                    Ihnen ist noch keine Klasse zugeteilt. Das macht die
                    Schulverwaltung.
                </Leer>
            )}
        </>
    );
}
