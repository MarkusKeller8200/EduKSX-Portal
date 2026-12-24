import { Button } from '@eduksx/ui';
import { router, usePage } from '@inertiajs/react';
import { Badge } from '@/components/bausteine';

/** «Gesehen»: Familien bestätigen, Lehrpersonen sehen, wer bestätigt hat. */
export default function Gesehen({
    adresse,
    titel,
    gesehen,
    gesehenVon,
}: {
    adresse: string;
    titel: string;
    gesehen: boolean;
    gesehenVon: string[];
}) {
    const { auth } = usePage().props;
    if (auth.user?.role === 'teacher') {
        return (
            <p className="small muted">
                {gesehenVon.length
                    ? `Gesehen von ${gesehenVon.join(', ')}`
                    : 'Noch von niemandem als gesehen bestätigt'}
            </p>
        );
    }
    return gesehen ? (
        <Badge cls="erfolg" sym="✓" text="gesehen" />
    ) : (
        <Button
            variant="outline"
            aria-label={`${titel} als gesehen bestätigen`}
            onClick={() =>
                router.post(`${adresse}/gesehen`, {}, { preserveScroll: true })
            }
        >
            Als gesehen bestätigen
        </Button>
    );
}
