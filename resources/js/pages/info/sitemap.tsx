import { Link, usePage } from '@inertiajs/react';
import Titel from '@/components/titel';
import type { Rolle } from '@/types/global';
import { t } from '@/lib/sprache';

type Seite = [adresse: string, titel: string, ausserhalb?: boolean];

const FAMILIE: Seite[] = [
    ['/', 'Start mit allen Kindern'],
    ['/dokumente', 'Dokumente zum Unterschreiben'],
];
const AUSTAUSCH: Seite[] = [
    ['/nachrichten', 'Nachrichten'],
    ['/nachrichten/neu', 'Neue Nachricht'],
    ['/mitteilungen', 'Mitteilungen'],
    ['/konto/benachrichtigungen', 'Benachrichtigungen einstellen'],
];
const UNTERRICHT: Seite[] = [
    ['/', 'Start mit allen Klassen'],
    ['/lehrperson/absenzen', 'Absenzen'],
    ['/lehrperson/resultate', 'Noten und Prüfungen'],
    ['/lehrperson/resultate/erfassen', 'Resultate erfassen'],
    ['/lehrperson/journal', 'Journal'],
    ['/lehrperson/aufgaben', 'Aufgaben'],
    ['/lehrperson/dokumente', 'Dokumente zum Unterschreiben'],
];
const SCHULLEITUNG: Seite[] = [
    ['/schulleitung/gesuche', 'Gesuche um Dispensation'],
    ['/mitteilungen', 'Mitteilungen'],
    ['/konto/benachrichtigungen', 'Benachrichtigungen einstellen'],
];
const ADMIN: Seite[] = [
    ['/admin', 'Übersicht'],
    ['/admin/konten', 'Konten'],
    ['/admin/klassen', 'Klassen'],
    ['/admin/lernende', 'Lernende und Bezugspersonen'],
    ['/admin/dienstkonten', 'Dienstkonten der Schnittstelle'],
    ['/admin/protokoll', 'Protokoll'],
    ['/admin/betrieb', 'Betrieb'],
];
const KONTO: Seite[] = [
    ['/konto', 'Mein Konto'],
    ['/konto/zwei-faktor', 'Zweiter Faktor'],
];
const INFORMATION: Seite[] = [
    ['/hilfe', 'Hilfe'],
    ['/entwickler', 'Schnittstelle'],
    ['/api/docs', 'API-Dokumentation', true],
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

/** Alle Seiten, die diese Person öffnen darf. Für Suchmaschinen gibt es /sitemap.xml. */
export default function Sitemap() {
    const { user } = usePage().props.auth;
    const teile: [string, Seite[]][] = [
        ...(user ? NACH_ROLLE[user.role] : []),
        [t('Konto'), user ? KONTO : [['/anmelden', t('Anmelden')]]],
        [t('Information'), INFORMATION],
    ];
    return (
        <article className="lesetext">
            <Titel>{t('Sitemap')}</Titel>
            <h1>{t('Sitemap')}</h1>
            {teile.map(([titel, seiten]) => (
                <section key={titel}>
                    <h2>{t(titel)}</h2>
                    <ul>
                        {seiten.map(([adresse, name, ausserhalb]) => (
                            <li key={adresse}>
                                {ausserhalb ? (
                                    <a href={adresse}>{t(name)}</a>
                                ) : (
                                    <Link href={adresse}>{t(name)}</Link>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            ))}
        </article>
    );
}
