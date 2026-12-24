import { buttonClasses } from '@eduksx/ui';
import { Link, usePage } from '@inertiajs/react';
import { Kopf } from '@/components/bausteine';
import Titel from '@/components/titel';
import { t } from '@/lib/sprache';

/** Kein Zugriff, nicht gefunden, zu viele Anfragen */
export default function Fehler({
    status,
    titel,
    text,
    nummer,
}: {
    status: number;
    titel: string;
    text: string;
    nummer: string;
}) {
    const { auth } = usePage().props;
    return (
        <>
            <Titel>{titel}</Titel>
            <Kopf titel={titel} unter={text} />
            <p className="flex flex-wrap gap-2">
                <Link className={buttonClasses({ size: 'lg' })} href="/">
                    {t('Zur Startseite')}
                </Link>
                <Link
                    className={buttonClasses({
                        variant: 'outline',
                        size: 'lg',
                    })}
                    href="/suche"
                >
                    {t('Suchen')}
                </Link>
                {status === 403 && auth.user ? (
                    <Link
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                        })}
                        href="/konto"
                    >
                        {t('Mein Konto')}
                    </Link>
                ) : null}
            </p>
            <p className="small muted mt-6">
                {t('Fehler :status, Fehlernummer ', { status: status })}
                <code className="break-all">{nummer}</code>
                {t('. Bitte bei einer Rückfrage angeben.')}
            </p>
        </>
    );
}
