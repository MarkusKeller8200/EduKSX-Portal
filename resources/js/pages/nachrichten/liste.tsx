import { buttonClasses } from '@eduksx/ui';
import { MessageCircle } from '@eduksx/ui/lucide';
import { Head, Link } from '@inertiajs/react';
import { Kopf, Leer } from '@/components/bausteine';
import { zeitpunkt } from '@/lib/anzeige';

type Unterhaltung = {
    id: string;
    betreff: string;
    mit: string;
    kind: string | null;
    am: string;
    ungelesen: boolean;
};

export default function Nachrichten({
    unterhaltungen,
    seite,
    mehr,
}: {
    unterhaltungen: Unterhaltung[];
    seite: number;
    mehr: boolean;
}) {
    return (
        <>
            <Head title="Nachrichten" />
            <Kopf
                titel="Nachrichten"
                aktionen={
                    <Link
                        href="/nachrichten/neu"
                        className={buttonClasses({ size: 'lg' })}
                    >
                        <MessageCircle aria-hidden="true" />
                        Neue Nachricht
                    </Link>
                }
            />
            {unterhaltungen.length ? (
                <ul className="liste">
                    {unterhaltungen.map((u) => (
                        <li key={u.id}>
                            <Link
                                href={`/nachrichten/${u.id}`}
                                className={`eintrag ${u.ungelesen ? 'neu' : ''}`}
                            >
                                <span className="text">
                                    <span className="titel block">
                                        {u.betreff}
                                        {u.ungelesen ? (
                                            <span className="sr-only">
                                                , ungelesen
                                            </span>
                                        ) : null}
                                    </span>
                                    <span className="small muted block">
                                        {[u.mit, u.kind]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </span>
                                    <span className="small muted">
                                        {zeitpunkt(u.am)}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>Noch keine Nachrichten.</Leer>
            )}
            {seite > 1 || mehr ? (
                <nav className="aktionen" aria-label="Seiten">
                    {seite > 1 ? (
                        <Link
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                            href={`/nachrichten?seite=${seite - 1}`}
                        >
                            Neuere
                        </Link>
                    ) : null}
                    {mehr ? (
                        <Link
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                            href={`/nachrichten?seite=${seite + 1}`}
                        >
                            Ältere
                        </Link>
                    ) : null}
                </nav>
            ) : null}
        </>
    );
}
