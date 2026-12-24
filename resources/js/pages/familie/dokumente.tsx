import { ChevronRight } from '@eduksx/ui/lucide';
import { Head, Link } from '@inertiajs/react';
import { Kopf, Leer, Stand } from '@/components/bausteine';
import { frist } from '@/lib/anzeige';
import { t } from '@/lib/sprache';

export type Anfrage = {
    id: string;
    titel: string;
    beschreibung: string | null;
    frist: string | null;
    kind: string;
    status: string;
    statusText: string;
    eigene: 'signed' | 'declined' | null;
    stufe: string;
    alle: boolean;
};

export default function Dokumente({ anfragen }: { anfragen: Anfrage[] }) {
    return (
        <>
            <Head title={t('Dokumente')} />
            <Kopf
                titel={t('Dokumente')}
                unter={t('Zum Lesen und Unterschreiben')}
            />
            {anfragen.length ? (
                <ul className="liste">
                    {anfragen.map((a) => (
                        <li key={a.id}>
                            <Link
                                href={`/dokumente/${a.id}`}
                                className="eintrag"
                            >
                                <span className="text">
                                    <span className="titel block">
                                        {a.titel}
                                    </span>
                                    <span className="small muted block">
                                        {[
                                            a.kind,
                                            a.status === 'open' && a.frist
                                                ? frist(a.frist)
                                                : '',
                                        ]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </span>
                                    {a.status === 'open' && a.eigene ? (
                                        <span className="small">
                                            {t(
                                                'Sie haben unterschrieben, es fehlt noch eine weitere Person.',
                                            )}
                                        </span>
                                    ) : null}
                                </span>
                                <Stand status={a.status} text={a.statusText} />
                                <ChevronRight aria-hidden="true" />
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>{t('Zurzeit gibt es nichts zu unterschreiben.')}</Leer>
            )}
        </>
    );
}
