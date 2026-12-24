import {
    Bell,
    CalendarX,
    ChartNoAxesColumn,
    ClipboardList,
    Ellipsis,
    FileSignature,
    GraduationCap,
    House,
    KeyRound,
    type LucideIcon,
    MessageCircle,
    NotebookPen,
    ScrollText,
    Settings,
    UserRound,
    Users,
} from '@eduksx/ui/lucide';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Zaehler } from '@/components/bausteine';
import type { Rolle } from '@/types/global';

type Punkt = [
    adresse: string,
    titel: string,
    symbol: LucideIcon,
    zaehler?: 'nachrichten' | 'mitteilungen',
];

const FAMILIE: Punkt[] = [
    ['/', 'Start', House],
    ['/nachrichten', 'Nachrichten', MessageCircle, 'nachrichten'],
    ['/dokumente', 'Dokumente', FileSignature],
    ['/mitteilungen', 'Mitteilungen', Bell, 'mitteilungen'],
    ['/konto', 'Konto', UserRound],
];

const PUNKTE: Record<Rolle, Punkt[]> = {
    guardian: FAMILIE,
    student: FAMILIE,
    teacher: [
        ['/', 'Start', House],
        ['/lehrperson/absenzen', 'Absenzen', CalendarX],
        ['/nachrichten', 'Nachrichten', MessageCircle, 'nachrichten'],
        ['/mitteilungen', 'Mitteilungen', Bell, 'mitteilungen'],
        ['/lehrperson/resultate', 'Noten', ChartNoAxesColumn],
        ['/lehrperson/journal', 'Journal', NotebookPen],
        ['/lehrperson/aufgaben', 'Aufgaben', ClipboardList],
        ['/lehrperson/dokumente', 'Dokumente', FileSignature],
        ['/konto', 'Konto', UserRound],
    ],
    admin: [
        ['/admin', 'Übersicht', House],
        ['/admin/konten', 'Konten', Users],
        ['/admin/klassen', 'Klassen', GraduationCap],
        ['/admin/lernende', 'Lernende', UserRound],
        ['/admin/dienstkonten', 'Dienstkonten', KeyRound],
        ['/admin/protokoll', 'Protokoll', ScrollText],
        ['/admin/betrieb', 'Betrieb', Settings],
        ['/konto', 'Konto', UserRound],
    ],
};

/** Auf dem Handy unten fünf Plätze, sonst eine Seitenleiste mit allem. */
export default function Navigation({ rolle }: { rolle: Rolle }) {
    const { props, url } = usePage();
    const pfad = url.split(/[?#]/)[0];
    const [offenFuer, setOffenFuer] = useState<string | null>(null);
    const offen = offenFuer === pfad;
    const punkte = PUNKTE[rolle];
    const direkt = punkte.length > 5 ? 4 : 5;
    const aktiv = punkte
        .map(([adresse]) => adresse)
        .filter(
            (a) =>
                a === pfad ||
                (a !== '/' && a !== '/admin' && pfad.startsWith(`${a}/`)),
        )
        .sort((a, b) => b.length - a.length)[0];

    return (
        <nav
            className={offen ? 'leiste offen' : 'leiste'}
            aria-label="Hauptmenü"
        >
            <ul>
                {punkte.map(([adresse, titel, Symbol, zaehler], i) => (
                    <li
                        key={adresse}
                        className={i >= direkt ? 'weitere' : undefined}
                    >
                        <Link
                            href={adresse}
                            className="leistenlink"
                            aria-current={
                                adresse === aktiv ? 'page' : undefined
                            }
                        >
                            <Symbol aria-hidden="true" />
                            {titel}
                            {zaehler ? (
                                <Zaehler
                                    zahl={props.offen[zaehler]}
                                    was="ungelesen"
                                />
                            ) : null}
                        </Link>
                    </li>
                ))}
                {punkte.length > 5 ? (
                    <li className="mehr">
                        <button
                            type="button"
                            className="leistenlink"
                            aria-expanded={offen}
                            data-aktiv={
                                punkte.findIndex(([a]) => a === aktiv) >= direkt
                            }
                            onClick={() => setOffenFuer(offen ? null : pfad)}
                        >
                            <Ellipsis aria-hidden="true" />
                            {offen ? 'Weniger' : 'Mehr'}
                        </button>
                    </li>
                ) : null}
            </ul>
        </nav>
    );
}
