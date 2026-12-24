import { Card, buttonClasses } from '@eduksx/ui';
import { ChevronRight } from '@eduksx/ui/lucide';
import { Head, Link } from '@inertiajs/react';
import { Badge, Kopf, Leer } from '@/components/bausteine';
import { anzahl, datum } from '@/lib/anzeige';

type Pruefung = {
    klasse: string | null;
    klasseId: string | null;
    art: string;
    artText: string;
    fach: string;
    titel: string;
    am: string;
    anzahl: number;
    veroeffentlicht: boolean;
};

const adresse = (p: Pruefung) =>
    `/lehrperson/resultate/erfassen?${new URLSearchParams({
        klasse: p.klasseId ?? '',
        art: p.art,
        fach: p.fach,
        titel: p.titel,
        am: p.am,
    }).toString()}`;

export default function Resultate({
    klassen,
    pruefungen,
}: {
    klassen: { id: string; name: string }[];
    pruefungen: Pruefung[];
}) {
    return (
        <>
            <Head title="Noten und Prüfungen" />
            <Kopf titel="Noten und Prüfungen" />
            {klassen.length ? (
                <Card className="mb-4 px-5">
                    <h2>Neu erfassen für</h2>
                    <div className="aktionen">
                        {klassen.map((k) => (
                            <Link
                                key={k.id}
                                className={buttonClasses({ size: 'lg' })}
                                href={`/lehrperson/resultate/erfassen?klasse=${k.id}`}
                            >
                                {k.name}
                            </Link>
                        ))}
                    </div>
                </Card>
            ) : null}
            {pruefungen.length ? (
                <ul className="liste">
                    {pruefungen.map((p) => (
                        <li key={adresse(p)}>
                            {p.klasseId ? (
                                <Link href={adresse(p)} className="eintrag">
                                    <Zeile pruefung={p} />
                                    <ChevronRight aria-hidden="true" />
                                </Link>
                            ) : (
                                <div className="eintrag">
                                    <Zeile pruefung={p} />
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>Noch nichts erfasst.</Leer>
            )}
        </>
    );
}

function Zeile({ pruefung: p }: { pruefung: Pruefung }) {
    return (
        <>
            <span className="text">
                <span className="titel block">{`${p.fach}: ${p.titel}`}</span>
                <span className="small muted">
                    {[
                        p.klasse,
                        p.artText,
                        datum(p.am),
                        anzahl(p.anzahl, 'Eintrag', 'Einträge'),
                    ]
                        .filter(Boolean)
                        .join(', ')}
                </span>
            </span>
            {p.veroeffentlicht ? (
                <Badge cls="erfolg" sym="✓" text="veröffentlicht" />
            ) : (
                <Badge cls="warnung" sym="○" text="Entwurf" />
            )}
        </>
    );
}
