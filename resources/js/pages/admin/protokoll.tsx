import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    buttonClasses,
} from '@eduksx/ui';
import { Head, Link } from '@inertiajs/react';
import { Kopf } from '@/components/bausteine';
import Tabelle from '@/components/tabelle';

const ZEIT = new Intl.DateTimeFormat('de-CH', {
    dateStyle: 'short',
    timeStyle: 'medium',
    timeZone: 'Europe/Zurich',
});

export default function Protokoll({
    art,
    seite,
    mehr,
    eintraege,
}: {
    art: 'sicherheit' | 'inhalte';
    seite: number;
    mehr: boolean;
    eintraege: {
        am: string;
        von: string;
        aktion: string;
        was: string;
        angaben: string;
    }[];
}) {
    return (
        <div>
            <Head title="Protokoll" />
            <Kopf titel="Protokoll" />
            <nav className="reiter" aria-label="Art des Protokolls">
                {(
                    [
                        ['sicherheit', 'Anmeldung und Konten'],
                        ['inhalte', 'Änderungen an Inhalten'],
                    ] as const
                ).map(([wert, text]) => (
                    <Link
                        key={wert}
                        className="reiterlink"
                        href={`/admin/protokoll?art=${wert}`}
                        aria-current={art === wert ? 'page' : undefined}
                    >
                        {text}
                    </Link>
                ))}
            </nav>
            <Tabelle>
                <TableHeader>
                    <TableRow>
                        <TableHead>Zeit</TableHead>
                        <TableHead>Von</TableHead>
                        <TableHead>Aktion</TableHead>
                        <TableHead>
                            {art === 'inhalte'
                                ? 'Eintrag und Felder'
                                : 'Angaben'}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {eintraege.map((e, i) => (
                        <TableRow key={i}>
                            <TableCell className="nowrap">
                                {ZEIT.format(
                                    new Date(
                                        e.am
                                            .replace(' ', 'T')
                                            .replace(/([+-]\d\d)$/, '$1:00'),
                                    ),
                                )}
                            </TableCell>
                            <TableCell>{e.von}</TableCell>
                            <TableCell>
                                <code>{e.aktion}</code>
                            </TableCell>
                            <TableCell className="small">
                                {[e.was, e.angaben].filter(Boolean).join(': ')}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Tabelle>
            {eintraege.length ? null : <p>Noch keine Einträge.</p>}
            <p className="aktionen mt-3">
                {seite > 1 ? (
                    <Link
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                        })}
                        href={`/admin/protokoll?art=${art}&seite=${seite - 1}`}
                    >
                        Neuere
                    </Link>
                ) : null}{' '}
                {mehr ? (
                    <Link
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                        })}
                        href={`/admin/protokoll?art=${art}&seite=${seite + 1}`}
                    >
                        Ältere
                    </Link>
                ) : null}
            </p>
        </div>
    );
}
