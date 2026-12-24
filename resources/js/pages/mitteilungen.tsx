import { Button, buttonClasses } from '@eduksx/ui';
import { Head, Link, router } from '@inertiajs/react';
import { Kopf, Leer } from '@/components/bausteine';
import { zeitpunkt } from '@/lib/anzeige';
import { t } from '@/lib/sprache';

export default function Mitteilungen({
    mitteilungen,
}: {
    mitteilungen: {
        id: string;
        text: string;
        kind: string | null;
        am: string;
        gelesen: boolean;
    }[];
}) {
    return (
        <>
            <Head title={t('Mitteilungen')} />
            <Kopf
                titel={t('Mitteilungen')}
                aktionen={
                    <>
                        {mitteilungen.some((m) => !m.gelesen) ? (
                            <Button
                                variant="outline"
                                size="lg"
                                onClick={() =>
                                    router.post('/mitteilungen/gelesen')
                                }
                            >
                                {t('Alle als gelesen markieren')}
                            </Button>
                        ) : null}
                        <Link
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                            href="/konto/benachrichtigungen"
                        >
                            {t('Einstellen')}
                        </Link>
                    </>
                }
            />
            {mitteilungen.length ? (
                <ul className="liste">
                    {mitteilungen.map((m) => (
                        <li key={m.id}>
                            <button
                                type="button"
                                className={`eintrag ${m.gelesen ? '' : 'neu'}`}
                                onClick={() =>
                                    router.post(`/mitteilungen/${m.id}`)
                                }
                            >
                                <span className="text">
                                    <span className="titel block">
                                        {m.text}
                                        {m.gelesen ? null : (
                                            <span className="sr-only">
                                                {t(', ungelesen')}
                                            </span>
                                        )}
                                    </span>
                                    <span className="small muted">
                                        {[m.kind, zeitpunkt(m.am)]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </span>
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>{t('Noch keine Mitteilungen.')}</Leer>
            )}
        </>
    );
}
