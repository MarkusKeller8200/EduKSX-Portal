import { Button, buttonClasses } from '@eduksx/ui';
import { Head, Link, router } from '@inertiajs/react';
import { Kopf, Leer } from '@/components/bausteine';
import { zeitpunkt } from '@/lib/anzeige';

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
            <Head title="Mitteilungen" />
            <Kopf
                titel="Mitteilungen"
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
                                Alle als gelesen markieren
                            </Button>
                        ) : null}
                        <Link
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                            href="/konto/benachrichtigungen"
                        >
                            Einstellen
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
                                                , ungelesen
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
                <Leer>Noch keine Mitteilungen.</Leer>
            )}
        </>
    );
}
