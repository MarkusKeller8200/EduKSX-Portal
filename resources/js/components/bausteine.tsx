import {
    Badge as Marke,
    type BadgeVariant,
    CountBadge,
    EmptyState,
    PageHeader,
} from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import { Fragment, type ReactNode } from 'react';
import { kindfarbe } from '@/lib/anzeige';

export type Ton = 'neutral' | 'info' | 'erfolg' | 'warnung' | 'fehler';

const TON: Record<Ton, BadgeVariant> = {
    neutral: 'outline',
    info: 'info',
    erfolg: 'success',
    warnung: 'warning',
    fehler: 'destructive',
};

/** Marke mit Zeichen und Text; die Farbe allein sagt nie etwas aus. */
export function Badge({
    cls,
    sym,
    text,
}: {
    cls: Ton;
    sym: string;
    text: ReactNode;
}) {
    return (
        <Marke variant={TON[cls]}>
            <span aria-hidden="true">{sym}</span>
            {text}
        </Marke>
    );
}

const STAND: Record<string, [Ton, string]> = {
    reported: ['info', '•'],
    confirmed: ['erfolg', '✓'],
    rejected: ['fehler', '✗'],
    withdrawn: ['neutral', '○'],
    open: ['warnung', '!'],
    signed: ['erfolg', '✓'],
    declined: ['fehler', '✗'],
};

export function Stand({ status, text }: { status: string; text: string }) {
    const [cls, sym] = STAND[status] ?? ['neutral', '○'];
    return <Badge cls={cls} sym={sym} text={text} />;
}

export function Kopf({
    titel,
    unter,
    aktionen,
}: {
    titel: string;
    unter?: ReactNode;
    aktionen?: ReactNode;
}) {
    return (
        <PageHeader
            className="mb-5"
            title={titel}
            description={unter}
            actions={aktionen}
        />
    );
}

export function Fakten({ paare }: { paare: [string, ReactNode][] }) {
    return (
        <dl className="fakten">
            {paare.map(([name, wert]) => (
                <Fragment key={name}>
                    <dt>{name}</dt>
                    <dd>{wert}</dd>
                </Fragment>
            ))}
        </dl>
    );
}

export function Kennzahl({
    href,
    titel,
    zahl,
    unter,
}: {
    href: string;
    titel: string;
    zahl: ReactNode;
    unter: ReactNode;
}) {
    return (
        <Link
            className="kachel rounded-lg border bg-card p-4 shadow-xs"
            href={href}
        >
            <div className="titel">{titel}</div>
            <div className="zahl">{zahl}</div>
            <div className="small muted">{unter}</div>
        </Link>
    );
}

export function Leer({ children }: { children: ReactNode }) {
    return <EmptyState className="mb-4" title={children} />;
}

export function Zaehler({ zahl, was }: { zahl: number; was: string }) {
    return zahl ? <CountBadge count={zahl} label={was} /> : null;
}

export function Kindmarke({ id, name }: { id: string; name: string }) {
    return (
        <span className={`kindmarke ${kindfarbe(id)}`} aria-hidden="true">
            {name.slice(0, 1)}
        </span>
    );
}
