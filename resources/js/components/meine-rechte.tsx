import { Card } from '@eduksx/ui';
import { RightsOverview } from '@eduksx/ui/experimental';
import { datum } from '@/lib/anzeige';
import { t } from '@/lib/sprache';

export type Rechte = {
    darf: string[];
    nicht: string[];
    /** Wer die Angaben dieser Person sieht und welche */
    sieht: string[];
    bezug: {
        name: string;
        klasse: string | null;
        darf: string[];
        bis: string | null;
    }[];
};

function Liste({ titel, punkte }: { titel: string; punkte: string[] }) {
    return punkte.length ? (
        <>
            <h3>{titel}</h3>
            <ul className="mb-3 list-disc space-y-1 pl-5 text-sm">
                {punkte.map((p) => (
                    <li key={p}>{p}</li>
                ))}
            </ul>
        </>
    ) : null;
}

/**
 * Was dieses Konto darf und was nicht, nach denselben Regeln wie der Zugriff. Rolle und Rechte zeigt der Baustein aus
 * @eduksx/ui; für wen sie gelten, was nicht geht und wer die eigenen Angaben sieht, kennt er nicht.
 */
export default function MeineRechte({
    rechte,
    rolle,
}: {
    rechte: Rechte;
    rolle: string;
}) {
    return (
        <Card className="mb-4 px-5" id="rechte">
            <RightsOverview
                className="mb-3"
                data={{
                    session: 'full',
                    organization: null,
                    basic_rights: rechte.darf,
                    access_role: null,
                    roles: [
                        {
                            name: rolle,
                            description: null,
                            origin: 'local',
                            valid_from: null,
                            valid_until: null,
                            rights: [],
                        },
                    ],
                    inactive: [],
                    available: [],
                    assigned_by: null,
                }}
                labels={{
                    title: t('Meine Rechte'),
                    roles: t('Eigene Rolle'),
                    assigned: t('zugewiesen'),
                    originLocal: t('Von der Schulverwaltung vergeben'),
                    basicRights: t('Sie können'),
                    basicRightsHint: t('Das ergibt sich aus Ihrer Rolle.'),
                }}
            />
            {rechte.bezug.length ? (
                <>
                    <h3>{t('Gilt für')}</h3>
                    <ul className="mb-3 list-disc space-y-1 pl-5 text-sm">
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
            <Liste titel={t('Sie können nicht')} punkte={rechte.nicht} />
            <Liste titel={t('Wer Ihre Angaben sieht')} punkte={rechte.sieht} />
            <p className="small muted">
                {t(
                    'Stimmt etwas nicht? Die Schulverwaltung ändert Zuordnungen und Rechte.',
                )}
            </p>
        </Card>
    );
}
