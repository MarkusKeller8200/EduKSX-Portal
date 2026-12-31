import { buttonClasses } from '@eduksx/ui';
import { MessageCircle } from '@eduksx/ui/lucide';
import { Head, Link } from '@inertiajs/react';
import { Badge, Kopf, Leer } from '@/components/bausteine';
import { zeitpunkt } from '@/lib/anzeige';
import { t } from '@/lib/sprache';

type Unterhaltung = {
    id: string;
    betreff: string;
    mit: string;
    kind: string | null;
    am: string;
    ungelesen: boolean;
    /** Umfrage oder Termine */
    frage: string | null;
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
            <Head title={t('Nachrichten')} />
            <Kopf
                titel={t('Nachrichten')}
                aktionen={
                    <Link
                        href="/nachrichten/neu"
                        className={buttonClasses({ size: 'lg' })}
                    >
                        <MessageCircle aria-hidden="true" />
                        {t('Neue Nachricht')}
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
                                                {t(', ungelesen')}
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
                                    {u.frage ? (
                                        <span className="ml-2">
                                            <Badge
                                                cls="info"
                                                sym="?"
                                                text={
                                                    u.frage === 'choice'
                                                        ? t('Umfrage')
                                                        : t('Termine')
                                                }
                                            />
                                        </span>
                                    ) : null}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>{t('Noch keine Nachrichten.')}</Leer>
            )}
            {seite > 1 || mehr ? (
                <nav className="aktionen" aria-label={t('Seiten')}>
                    {seite > 1 ? (
                        <Link
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                            href={`/nachrichten?seite=${seite - 1}`}
                        >
                            {t('Neuere')}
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
                            {t('Ältere')}
                        </Link>
                    ) : null}
                </nav>
            ) : null}
        </>
    );
}
