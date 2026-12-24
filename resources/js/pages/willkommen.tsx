import { buttonClasses } from '@eduksx/ui';
import {
    CalendarX,
    ChartNoAxesColumn,
    FileSignature,
    MessageCircle,
} from '@eduksx/ui/lucide';
import { Head, Link } from '@inertiajs/react';

const TEILE = [
    [CalendarX, 'Absenzen melden', 'Krankheit, Arzttermin, Jokertag'],
    [ChartNoAxesColumn, 'Noten sehen', 'dazu Journal und Aufgaben'],
    [FileSignature, 'Unterschreiben', 'mit dem Finger oder dem Namen'],
    [MessageCircle, 'Nachrichten', 'direkt mit der Lehrperson'],
] as const;

export default function Willkommen() {
    return (
        <div className="schmal">
            <Head title="Willkommen" />
            <h1>Portal für Eltern und Lernende</h1>
            <p className="muted mt-2">
                Der Draht zur Schule, auf dem Handy und am Computer.
            </p>
            <ul className="liste mt-6">
                {TEILE.map(([Symbol, titel, text]) => (
                    <li key={titel} className="eintrag">
                        <Symbol aria-hidden="true" />
                        <span className="text">
                            <span className="titel block">{titel}</span>
                            <span className="small muted">{text}</span>
                        </span>
                    </li>
                ))}
            </ul>
            <Link
                href="/anmelden"
                className={buttonClasses({ size: 'lg', className: 'w-full' })}
            >
                Anmelden
            </Link>
            <p className="small muted mt-4">
                Den Zugang erhalten Sie von Ihrer Schule als persönliche
                Einladung.
            </p>
        </div>
    );
}
