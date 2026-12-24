import { Card } from '@eduksx/ui';
import { datum } from '@/lib/anzeige';
import { t } from '@/lib/sprache';

export type Rechte = {
    darf: string[];
    nicht: string[];
    bezug: {
        name: string;
        klasse: string | null;
        darf: string[];
        bis: string | null;
    }[];
};

/** Was dieses Konto darf und was nicht, nach denselben Regeln wie der Zugriff */
export default function MeineRechte({ rechte }: { rechte: Rechte }) {
    return (
        <Card className="mb-4 px-5" id="rechte">
            <h2>{t('Meine Rechte')}</h2>
            {rechte.darf.length ? (
                <>
                    <h3>{t('Sie können')}</h3>
                    <ul className="mb-3 list-disc pl-5">
                        {rechte.darf.map((r) => (
                            <li key={r}>{r}</li>
                        ))}
                    </ul>
                </>
            ) : null}
            {rechte.bezug.length ? (
                <>
                    <h3>{t('Gilt für')}</h3>
                    <ul className="mb-3 list-disc pl-5">
                        {rechte.bezug.map((b) => (
                            <li key={`${b.name}-${b.klasse}`}>
                                <strong>
                                    {[b.name, b.klasse]
                                        .filter(Boolean)
                                        .join(', ')}
                                </strong>
                                {b.darf.length ? `: ${b.darf.join(', ')}` : ''}
                                {b.bis
                                    ? t(' (bis :bis)', { bis: datum(b.bis) })
                                    : ''}
                            </li>
                        ))}
                    </ul>
                </>
            ) : null}
            <h3>{t('Sie können nicht')}</h3>
            <ul className="mb-3 list-disc pl-5">
                {rechte.nicht.map((r) => (
                    <li key={r}>{r}</li>
                ))}
            </ul>
            <p className="small muted">
                {t(
                    'Stimmt etwas nicht? Die Schulverwaltung ändert Zuordnungen und Rechte.',
                )}
            </p>
        </Card>
    );
}
