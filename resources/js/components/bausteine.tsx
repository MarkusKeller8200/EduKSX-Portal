import { Link } from '@inertiajs/react';
import { Fragment, type ReactNode } from 'react';
import { kindfarbe } from '@/lib/anzeige';

export type Ton = 'neutral' | 'info' | 'erfolg' | 'warnung' | 'fehler';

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
        <span className={`badge ${cls}`}>
            <span aria-hidden="true">{sym}</span>
            {text}
        </span>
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
        <div className="seitenkopf">
            <div>
                <h1>{titel}</h1>
                {unter ? <p className="muted">{unter}</p> : null}
            </div>
            {aktionen ? <div className="aktionen">{aktionen}</div> : null}
        </div>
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
        <Link className="karte kachel" href={href}>
            <div className="titel">{titel}</div>
            <div className="zahl">{zahl}</div>
            <div className="small muted">{unter}</div>
        </Link>
    );
}

export function Leer({ children }: { children: ReactNode }) {
    return <p className="leer">{children}</p>;
}

export function Zaehler({ zahl, was }: { zahl: number; was: string }) {
    return zahl ? (
        <span className="zaehler">
            <span aria-hidden="true">{zahl > 99 ? '99+' : zahl}</span>
            <span className="sr-only">{`, ${zahl} ${was}`}</span>
        </span>
    ) : null;
}

export function Kindmarke({ id, name }: { id: string; name: string }) {
    return (
        <span className={`kindmarke ${kindfarbe(id)}`} aria-hidden="true">
            {name.slice(0, 1)}
        </span>
    );
}
