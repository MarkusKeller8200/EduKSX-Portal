import {
    Alert,
    Button,
    Card,
    Input,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Head, useForm } from '@inertiajs/react';
import { Badge, Kopf, type Ton } from '@/components/bausteine';
import { Feld, Haken } from '@/components/formular';
import Tabelle from '@/components/tabelle';

type Einstellung = {
    key: string;
    typ: string;
    name: string;
    wert: boolean | number;
    von: number | null;
    bis: number | null;
    /** Name der Umgebungsvariable, die den Wert festlegt */
    gesperrt: string | null;
};
type Seite = {
    einstellungen: Einstellung[];
    versand: boolean;
    sicherung: { name: string; status: string; hint: string | null }[];
    viren: { name: string; status: string; hint: string | null };
    loeschen: { was: string; frist: string; anzahl: number }[];
};

const STAND: Record<string, { cls: Ton; sym: string }> = {
    ok: { cls: 'erfolg', sym: '✓' },
    warning: { cls: 'warnung', sym: '!' },
    error: { cls: 'fehler', sym: '✗' },
};

/** Betrieb: Was läuft von selbst, und was täte der nächste Lauf? */
export default function Betrieb({
    einstellungen,
    versand,
    sicherung,
    viren,
    loeschen,
}: Seite) {
    const form = useForm<{ werte: Record<string, boolean | number | string> }>({
        werte: Object.fromEntries(einstellungen.map((e) => [e.key, e.wert])),
    });
    const setzen = (key: string, wert: boolean | string) =>
        form.setData('werte', { ...form.data.werte, [key]: wert });
    const schalter = (key: string) => {
        const e = einstellungen.find((x) => x.key === key)!;
        return (
            <Haken
                an={Boolean(form.data.werte[key])}
                gesperrt={e.gesperrt !== null}
                aendern={(an) => setzen(key, an)}
                name={`${e.name}${e.gesperrt ? ` (festgelegt durch ${e.gesperrt})` : ''}`}
            />
        );
    };
    const zahlfelder = (passt: (key: string) => boolean) =>
        einstellungen
            .filter((e) => e.typ === 'int' && passt(e.key))
            .map((e) => (
                <Feld
                    key={e.key}
                    name={`${e.name}${e.key.endsWith('_monate') ? ' (Monate)' : e.key.endsWith('_tage') ? ' (Tage)' : ''}`}
                    hinweis={
                        e.gesperrt
                            ? `festgelegt durch ${e.gesperrt}`
                            : undefined
                    }
                >
                    {(m) => (
                        <Input
                            {...m}
                            type="number"
                            min={e.von ?? undefined}
                            max={e.bis ?? undefined}
                            disabled={e.gesperrt !== null}
                            value={String(form.data.werte[e.key])}
                            onChange={(x) => setzen(e.key, x.target.value)}
                        />
                    )}
                </Feld>
            ));
    return (
        <div>
            <Head title="Betrieb" />
            <Kopf
                titel="Betrieb"
                unter="Funktionen und Aufgaben, die von selbst laufen. Die Löschfristen sind ab Werk ausgeschaltet."
            />
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put('/admin/betrieb', { preserveScroll: true });
                }}
            >
                <Card className="mb-4 px-5">
                    <h2>Funktionen</h2>
                    {versand ? null : (
                        <Alert>
                            Der E-Mail-Versand ist nicht eingerichtet. Hinweise
                            gehen darum nur an die App.
                        </Alert>
                    )}
                    {einstellungen
                        .filter(
                            (e) =>
                                e.typ === 'bool' &&
                                e.key !== 'loeschfristen.aktiv',
                        )
                        .map((e) => (
                            <div key={e.key}>{schalter(e.key)}</div>
                        ))}
                    <div className="zeile mt-3">
                        {zahlfelder((key) => !key.startsWith('loeschfristen.'))}
                    </div>
                </Card>
                <Card className="mb-4 px-5">
                    <h2>Sicherung</h2>
                    <p className="small muted">
                        Täglich um 2.30 Uhr, verschlüsselt. Den Schlüssel zum
                        Zurückspielen und eine Kopie ausserhalb dieses Rechners
                        aufbewahren.
                    </p>
                    <ul className="my-3 grid gap-2">
                        {sicherung.map((s) => (
                            <li key={s.name}>
                                <Badge
                                    {...(STAND[s.status] ?? STAND.warning)}
                                    text={s.name}
                                />
                                {s.hint ? (
                                    <span className="small muted ml-2">
                                        {s.hint}
                                    </span>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </Card>
                <Card className="mb-4 px-5">
                    <h2>Virenprüfung</h2>
                    <p className="small muted">
                        Prüft Anhänge und Dokumente auf dem eigenen Server,
                        bevor sie gespeichert werden.
                    </p>
                    <p className="my-3">
                        <Badge
                            {...(STAND[viren.status] ?? STAND.warning)}
                            text={viren.name}
                        />
                        {viren.hint ? (
                            <span className="small muted ml-2">
                                {viren.hint}
                            </span>
                        ) : null}
                    </p>
                </Card>
                <Card className="mb-4 px-5">
                    <h2>Löschfristen</h2>
                    <p className="small muted">
                        Täglich um 3.15 Uhr. Die Fristen sind ein Vorschlag und
                        vor dem Einschalten zu bestätigen. Gelöschtes lässt sich
                        nicht zurückholen.
                    </p>
                    <div className="my-3">
                        {schalter('loeschfristen.aktiv')}
                    </div>
                    <div className="formular">
                        <div className="zeile">
                            {zahlfelder((key) =>
                                key.startsWith('loeschfristen.'),
                            )}
                        </div>
                    </div>
                    <h3 className="mt-4">
                        Das löscht der nächste Lauf nach den gespeicherten
                        Fristen
                    </h3>
                    <Tabelle>
                        <TableHeader>
                            <TableRow>
                                <TableHead scope="col">Was</TableHead>
                                <TableHead scope="col">Frist</TableHead>
                                <TableHead scope="col">Anzahl</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {loeschen.map((l) => (
                                <TableRow key={l.was}>
                                    <TableHead scope="row">{l.was}</TableHead>
                                    <TableCell>{l.frist}</TableCell>
                                    <TableCell numeric>{l.anzahl}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Tabelle>
                </Card>
                {form.errors.werte ? (
                    <p className="fehlertext" role="alert">
                        {form.errors.werte}
                    </p>
                ) : null}
                <Button
                    type="submit"
                    size="lg"
                    className="mt-4"
                    disabled={form.processing}
                >
                    Speichern
                </Button>
            </form>
        </div>
    );
}
