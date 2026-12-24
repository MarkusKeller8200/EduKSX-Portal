import { Button, Card } from '@eduksx/ui';
import { Head } from '@inertiajs/react';
import { Fakten, Kopf, Leer } from '@/components/bausteine';
import { zeitpunkt } from '@/lib/anzeige';

export default function Nachweis({
    dokument: d,
    unterschriften,
}: {
    dokument: {
        titel: string;
        datei: string;
        pruefsumme: string;
        kind: string;
        status: string;
    };
    unterschriften: {
        name: string;
        konto: string;
        entscheid: string;
        weg: string;
        am: string;
        bild: string | null;
        pruefsumme: string;
    }[];
}) {
    return (
        <>
            <Head title={`Nachweis: ${d.titel}`} />
            <Kopf
                titel="Nachweis der Unterschrift"
                aktionen={
                    <Button
                        variant="outline"
                        size="lg"
                        onClick={() => window.print()}
                    >
                        Drucken
                    </Button>
                }
            />
            <Card className="mb-4 px-5">
                <Fakten
                    paare={[
                        ['Dokument', d.titel],
                        ['Datei', d.datei],
                        ['Für', d.kind],
                        ['Stand', d.status],
                        ['Prüfsumme (SHA-256)', <code>{d.pruefsumme}</code>],
                    ]}
                />
            </Card>
            {unterschriften.length ? null : (
                <Leer>Noch keine Unterschrift.</Leer>
            )}
            {unterschriften.map((u) => (
                <Card key={`${u.name}${u.am}`} className="mb-4 px-5">
                    <h2>{u.name}</h2>
                    {u.bild ? (
                        <img
                            src={u.bild}
                            alt={`Unterschrift von ${u.name}`}
                            className="unterschriftbild mb-3"
                        />
                    ) : null}
                    <Fakten
                        paare={[
                            ['Konto', u.konto],
                            [
                                'Entscheid',
                                u.entscheid === 'signed'
                                    ? 'unterschrieben'
                                    : 'abgelehnt',
                            ],
                            ['Zeitpunkt', zeitpunkt(u.am)],
                            ...(u.entscheid === 'signed'
                                ? ([['Weg', u.weg]] as [string, string][])
                                : []),
                            [
                                'Datei unverändert',
                                u.pruefsumme === d.pruefsumme ? 'ja' : 'nein',
                            ],
                        ]}
                    />
                </Card>
            ))}
            <p className="small muted">
                Einfache elektronische Unterschrift. Sie ist einer
                handschriftlichen nicht gleichgestellt.
            </p>
        </>
    );
}
