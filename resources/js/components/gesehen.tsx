import { Button } from '@eduksx/ui';
import { router, usePage } from '@inertiajs/react';
import { Badge } from '@/components/bausteine';
import { t } from '@/lib/sprache';

/** «Gesehen»: Familien bestätigen, Lehrpersonen sehen, wer bestätigt hat. */
export default function Gesehen({
    adresse,
    titel,
    gesehen,
    gesehenVon,
    darf = true,
}: {
    adresse: string;
    titel: string;
    gesehen: boolean;
    gesehenVon: string[];
    /** Eltern volljähriger Lernender lesen nur */
    darf?: boolean;
}) {
    const { auth } = usePage().props;
    if (auth.user?.role === 'teacher') {
        return (
            <p className="small muted">
                {gesehenVon.length
                    ? t('Gesehen von :gesehenvon', {
                          gesehenvon: gesehenVon.join(', '),
                      })
                    : t('Noch von niemandem als gesehen bestätigt')}
            </p>
        );
    }
    if (!darf) {
        return null;
    }
    return gesehen ? (
        <Badge cls="erfolg" sym="✓" text={t('gesehen')} />
    ) : (
        <Button
            variant="outline"
            aria-label={t(':titel als gesehen bestätigen', { titel: titel })}
            onClick={() =>
                router.post(`${adresse}/gesehen`, {}, { preserveScroll: true })
            }
        >
            {t('Als gesehen bestätigen')}
        </Button>
    );
}
