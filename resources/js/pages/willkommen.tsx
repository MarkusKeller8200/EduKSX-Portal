import { buttonClasses } from '@eduksx/ui';
import {
    CalendarX,
    ChartNoAxesColumn,
    FileSignature,
    MessageCircle,
} from '@eduksx/ui/lucide';
import { Head, Link } from '@inertiajs/react';
import Sprachwahl from '@/components/sprachwahl';
import { t } from '@/lib/sprache';

const TEILE = [
    [CalendarX, 'Absenzen melden', 'Krankheit, Arzttermin, Jokertag'],
    [ChartNoAxesColumn, 'Noten sehen', 'dazu Journal und Aufgaben'],
    [FileSignature, 'Unterschreiben', 'mit dem Finger oder dem Namen'],
    [MessageCircle, 'Nachrichten', 'direkt mit der Lehrperson'],
] as const;

export default function Willkommen() {
    return (
        <div className="schmal">
            <Head title={t('Willkommen')} />
            <Sprachwahl />
            <h1>{t('Portal für Eltern und Lernende')}</h1>
            <p className="muted mt-2">
                {t('Der Draht zur Schule, auf dem Handy und am Computer.')}
            </p>
            <ul className="liste mt-6">
                {TEILE.map(([Symbol, titel, text]) => (
                    <li key={titel} className="eintrag">
                        <Symbol aria-hidden="true" />
                        <span className="text">
                            <span className="titel block">{t(titel)}</span>
                            <span className="small muted">{t(text)}</span>
                        </span>
                    </li>
                ))}
            </ul>
            <Link
                href="/anmelden"
                className={buttonClasses({ size: 'lg', className: 'w-full' })}
            >
                {t('Anmelden')}
            </Link>
            <p className="small muted mt-4">
                {t(
                    'Den Zugang erhalten Sie von Ihrer Schule als persönliche Einladung.',
                )}
            </p>
        </div>
    );
}
