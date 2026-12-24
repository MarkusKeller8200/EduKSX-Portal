import { t } from '@/lib/sprache';
import { CountBadge, type DockAction, type NavGroup } from '@eduksx/ui';
import {
    Bell,
    CalendarX,
    ChartNoAxesColumn,
    ClipboardList,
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
import { usePage } from '@inertiajs/react';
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
    principal: [
        ['/schulleitung/gesuche', 'Gesuche', CalendarX],
        ['/mitteilungen', 'Mitteilungen', Bell, 'mitteilungen'],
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

function aktiveAdresse(punkte: Punkt[], pfad: string): string | undefined {
    return punkte
        .map(([adresse]) => adresse)
        .filter(
            (a) =>
                a === pfad ||
                (a !== '/' && a !== '/admin' && pfad.startsWith(`${a}/`)),
        )
        .sort((a, b) => b.length - a.length)[0];
}

/** Alle Seiten der Rolle, für Seitenleiste, Suche und Leiste unten */
export function useMenue(rolle: Rolle | undefined) {
    const { props, url } = usePage();
    const punkte = rolle ? PUNKTE[rolle] : [];
    const aktiv = aktiveAdresse(punkte, url.split(/[?#]/)[0]);
    const anzahl = (z?: 'nachrichten' | 'mitteilungen') =>
        z ? props.offen[z] : 0;
    const gruppen: NavGroup[] = punkte.map(
        ([href, titel, Symbol, zaehler]) => ({
            id: href,
            href,
            label: anzahl(zaehler)
                ? `${t(titel)} (${anzahl(zaehler)})`
                : t(titel),
            icon: <Symbol aria-hidden="true" />,
        }),
    );
    // Unten am Handy höchstens fünf Plätze, der Rest steht im Menü
    const unten: DockAction[] = punkte
        .slice(0, punkte.length > 5 ? 4 : 5)
        .map(([href, titel, Symbol, zaehler]) => ({
            href,
            label: t(titel),
            current: href === aktiv,
            icon: (
                <span className="relative inline-flex">
                    <Symbol aria-hidden="true" />
                    {anzahl(zaehler) ? (
                        <CountBadge
                            className="absolute -top-2 left-3"
                            count={anzahl(zaehler)}
                            label={t('ungelesen')}
                        />
                    ) : null}
                </span>
            ),
        }));
    const seiten = punkte.map(([href, label]) => ({ href, label: t(label) }));
    return { aktiv, gruppen, unten, seiten };
}
