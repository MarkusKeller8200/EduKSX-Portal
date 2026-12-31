import { Sitemap, SITEMAP_LABELS, type SitemapSection } from '@eduksx/ui';
import { Link, usePage } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import Titel from '@/components/titel';
import type { Rolle } from '@/types/global';
import { t } from '@/lib/sprache';

/** `ueber`: Titel der Seite, von der ein Link hierher führt; ohne Angabe steht die Seite im Menü oder in der Fusszeile. */
type Seite = [adresse: string, titel: string, ueber?: string];

const FAMILIE: Seite[] = [
    ['/', 'Start mit allen Kindern'],
    ['/dokumente', 'Dokumente zum Unterschreiben'],
];
const AUSTAUSCH: Seite[] = [
    ['/nachrichten', 'Nachrichten'],
    ['/nachrichten/neu', 'Neue Nachricht', 'Nachrichten'],
    ['/mitteilungen', 'Mitteilungen'],
    ['/konto/benachrichtigungen', 'Benachrichtigungen einstellen', 'Konto'],
];
const UNTERRICHT: Seite[] = [
    ['/', 'Start mit allen Klassen'],
    ['/lehrperson/absenzen', 'Absenzen'],
    ['/lehrperson/resultate', 'Noten und Prüfungen'],
    [
        '/lehrperson/resultate/erfassen',
        'Resultate erfassen',
        'Noten und Prüfungen',
    ],
    ['/lehrperson/journal', 'Journal'],
    ['/lehrperson/aufgaben', 'Aufgaben'],
    ['/lehrperson/dokumente', 'Dokumente zum Unterschreiben'],
];
const SCHULLEITUNG: Seite[] = [
    ['/schulleitung/gesuche', 'Gesuche um Dispensation'],
    ['/mitteilungen', 'Mitteilungen'],
    ['/konto/benachrichtigungen', 'Benachrichtigungen einstellen', 'Konto'],
];
const ADMIN: Seite[] = [
    ['/admin', 'Übersicht'],
    ['/admin/konten', 'Konten'],
    ['/admin/klassen', 'Klassen'],
    ['/admin/lernende', 'Lernende und Bezugspersonen'],
    ['/admin/lernende/import', 'Import aus CSV'],
    ['/admin/dienstkonten', 'Dienstkonten der Schnittstelle'],
    ['/admin/protokoll', 'Protokoll'],
    ['/admin/betrieb', 'Betrieb'],
];
const KONTO: Seite[] = [
    ['/konto', 'Mein Konto'],
    ['/konto/zwei-faktor', 'Zweiter Faktor', 'Mein Konto'],
];
const INFORMATION: Seite[] = [
    ['/hilfe', 'Hilfe'],
    ['/entwickler', 'Schnittstelle'],
    ['/api/docs', 'API-Dokumentation'],
    ['/versionen', 'Versionen'],
    ['/ki-hinweise', 'Hinweise zu KI'],
    ['/rechtliches', 'Rechtliches und Lizenzen'],
    ['/datenschutz', 'Datenschutz'],
    ['/impressum', 'Impressum'],
];
const NACH_ROLLE: Record<Rolle, [string, Seite[]][]> = {
    guardian: [
        ['Kinder', FAMILIE],
        ['Austausch', AUSTAUSCH],
    ],
    student: [
        ['Schule', FAMILIE],
        ['Austausch', AUSTAUSCH],
    ],
    teacher: [
        ['Unterricht', UNTERRICHT],
        ['Austausch', AUSTAUSCH],
    ],
    principal: [['Schulleitung', SCHULLEITUNG]],
    admin: [['Administration', ADMIN]],
};

/** Die API-Dokumentation ist keine Seite von Inertia und lädt ganz. */
function Seitenlink({ href, ...rest }: ComponentProps<'a'> & { href: string }) {
    return href.startsWith('/api/') ? (
        <a href={href} {...rest} />
    ) : (
        <Link href={href} className={rest.className}>
            {rest.children}
        </Link>
    );
}

/** Alle Seiten, die diese Person öffnen darf. Für Suchmaschinen gibt es /sitemap.xml. */
export default function Seitenuebersicht() {
    const { user } = usePage().props.auth;
    const teile: [string, Seite[]][] = [
        ...(user ? NACH_ROLLE[user.role] : []),
        ['Konto', user ? KONTO : [['/anmelden', 'Anmelden']]],
        ['Information', INFORMATION],
    ];
    const abschnitte: SitemapSection[] = teile.map(([titel, seiten]) => ({
        id: titel,
        label: t(titel),
        nodes: seiten.map(([href, name, ueber]) => ({
            id: href,
            href,
            label: t(name),
            reach: ueber ? 'link' : 'menu',
            via: ueber ? t(ueber) : undefined,
            children: [],
        })),
    }));
    return (
        <>
            <Titel>{t('Sitemap')}</Titel>
            <h1>{t('Sitemap')}</h1>
            <Sitemap
                className="mt-4 max-w-3xl"
                sections={abschnitte}
                // Adressen helfen beim Verwalten, Eltern und Lernenden nicht
                showPaths={user?.role === 'admin'}
                linkComponent={Seitenlink}
                labels={{
                    pages: t('Seiten'),
                    withoutMenu: t('ohne Menüpunkt'),
                    search: t('Seiten suchen'),
                    searchPlaceholder: t('Name der Seite'),
                    filter: t('Anzeige'),
                    all: t('Alle Seiten'),
                    onlyWithoutMenu: t('Nur ohne Menüpunkt'),
                    jumpTo: t('Abschnitte'),
                    noResults: t('Keine Treffer.'),
                    results: (n) =>
                        n === 1
                            ? t('1 Seite gefunden')
                            : t(':anzahl Seiten gefunden', { anzahl: n }),
                    reach: { ...SITEMAP_LABELS.reach, link: t('über Seite') },
                    via: t('Weg'),
                }}
            />
        </>
    );
}
