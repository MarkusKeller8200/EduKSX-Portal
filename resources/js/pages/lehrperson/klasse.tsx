import { buttonClasses } from '@eduksx/ui';
import { Head, Link } from '@inertiajs/react';
import { Badge, Kindmarke, Kopf, Leer } from '@/components/bausteine';
import { anzahl } from '@/lib/anzeige';
import type { Kind } from '@/types/global';

export default function Klasse({
    klasse,
    lernende,
}: {
    klasse: { id: string; name: string };
    lernende: (Kind & { erreichbar: number; eigenesKonto: boolean })[];
}) {
    return (
        <>
            <Head title={klasse.name} />
            <Kopf
                titel={klasse.name}
                unter={anzahl(lernende.length, 'lernende Person', 'Lernende')}
                aktionen={
                    <Link
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                        })}
                        href={`/lehrperson/resultate/erfassen?klasse=${klasse.id}`}
                    >
                        Resultate erfassen
                    </Link>
                }
            />
            {lernende.length ? (
                <ul className="liste">
                    {lernende.map((k) => (
                        <li key={k.id} className="eintrag flex-wrap">
                            <Kindmarke id={k.id} name={k.vorname} />
                            <div className="text">
                                <div className="titel">{k.name}</div>
                                <p className="small muted">
                                    {k.volljaehrig
                                        ? 'volljährig, entscheidet selbst'
                                        : k.erreichbar
                                          ? `${anzahl(k.erreichbar, 'Bezugsperson', 'Bezugspersonen')} mit Konto`
                                          : ''}
                                </p>
                                {k.erreichbar || k.volljaehrig ? null : (
                                    <Badge
                                        cls="warnung"
                                        sym="!"
                                        text="niemand mit Konto erreichbar"
                                    />
                                )}
                            </div>
                            <div className="aktionen">
                                {(
                                    [
                                        [`/kinder/${k.id}/resultate`, 'Noten'],
                                        [
                                            `/kinder/${k.id}/absenzen`,
                                            'Absenzen',
                                        ],
                                        [
                                            `/lehrperson/journal?kind=${k.id}`,
                                            'Journaleintrag',
                                        ],
                                    ] as const
                                ).map(([adresse, titel]) => (
                                    <Link
                                        key={titel}
                                        className={buttonClasses({
                                            variant: 'outline',
                                        })}
                                        href={adresse}
                                        aria-label={`${titel}: ${k.name}`}
                                    >
                                        {titel}
                                    </Link>
                                ))}
                            </div>
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>In dieser Klasse ist noch niemand.</Leer>
            )}
        </>
    );
}
