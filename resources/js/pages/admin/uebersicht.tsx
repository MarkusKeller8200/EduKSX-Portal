import { Alert } from '@eduksx/ui';
import { Head } from '@inertiajs/react';
import { Kennzahl, Kopf } from '@/components/bausteine';

export default function Administration({
    zahlen,
    mail,
}: {
    zahlen: {
        konten: number;
        ohneZweitenFaktor: number;
        klassen: number;
        lernende: number;
        dienstkonten: number;
    };
    mail: boolean;
}) {
    return (
        <div>
            <Head title="Administration" />
            <Kopf titel="Administration" />
            {mail ? null : (
                <Alert>
                    Der E-Mail-Versand ist nicht eingerichtet. Links für neue
                    Konten und neue Passwörter erscheinen darum hier, zum
                    persönlichen Weitergeben.
                </Alert>
            )}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Kennzahl
                    href="/admin/konten"
                    titel="Konten"
                    zahl={zahlen.konten}
                    unter={
                        zahlen.ohneZweitenFaktor
                            ? `${zahlen.ohneZweitenFaktor} noch ohne zweiten Faktor`
                            : 'aktiv'
                    }
                />
                <Kennzahl
                    href="/admin/klassen"
                    titel="Klassen"
                    zahl={zahlen.klassen}
                    unter="im laufenden Schuljahr"
                />
                <Kennzahl
                    href="/admin/lernende"
                    titel="Lernende"
                    zahl={zahlen.lernende}
                    unter="mit Bezugspersonen und Rechten"
                />
                <Kennzahl
                    href="/admin/dienstkonten"
                    titel="Dienstkonten"
                    zahl={zahlen.dienstkonten}
                    unter="Zugänge für die Schnittstelle"
                />
                <Kennzahl
                    href="/admin/protokoll"
                    titel="Protokoll"
                    zahl="→"
                    unter="Anmeldungen und Änderungen"
                />
                <Kennzahl
                    href="/admin/betrieb"
                    titel="Betrieb"
                    zahl="→"
                    unter="Funktionen und Löschfristen"
                />
            </div>
        </div>
    );
}
