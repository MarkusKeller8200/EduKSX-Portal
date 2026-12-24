import Titel from '@/components/titel';
import { seitensprache, t } from '@/lib/sprache';

/** Informationsseite aus einer Markdown-Datei unter resources/inhalt (auf dem Server ohne HTML-Eingaben umgewandelt). */
export default function Text({ titel, html }: { titel: string; html: string }) {
    return (
        <>
            <Titel>{titel}</Titel>
            {seitensprache() === 'de' ? null : (
                <p className="small muted mb-4">
                    {t('Diese Seite gibt es nur auf Deutsch.')}
                </p>
            )}
            <article
                className="lesetext"
                dangerouslySetInnerHTML={{ __html: html }}
            />
        </>
    );
}
