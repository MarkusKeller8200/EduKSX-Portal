import { Head, useForm } from '@inertiajs/react';
import { Kopf } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import Tabellenrahmen from '@/components/tabellenrahmen';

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
    loeschen: { was: string; frist: string; anzahl: number }[];
};

/** Betrieb: Was läuft von selbst, und was täte der nächste Lauf? */
export default function Betrieb({ einstellungen, versand, loeschen }: Seite) {
    const form = useForm<{ werte: Record<string, boolean | number | string> }>({
        werte: Object.fromEntries(einstellungen.map((e) => [e.key, e.wert])),
    });
    const setzen = (key: string, wert: boolean | string) =>
        form.setData('werte', { ...form.data.werte, [key]: wert });
    const schalter = (key: string) => {
        const e = einstellungen.find((x) => x.key === key)!;
        return (
            <label className="haken">
                <input
                    type="checkbox"
                    checked={Boolean(form.data.werte[key])}
                    disabled={e.gesperrt !== null}
                    onChange={(x) => setzen(key, x.target.checked)}
                />
                {e.name}
                {e.gesperrt ? ` (festgelegt durch ${e.gesperrt})` : ''}
            </label>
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
                        <input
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
                <section className="karte">
                    <h2>Funktionen</h2>
                    {versand ? null : (
                        <p className="meldung">
                            Der E-Mail-Versand ist nicht eingerichtet. Hinweise
                            gehen darum nur an die App.
                        </p>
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
                </section>
                <section className="karte">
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
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    <th scope="col">Was</th>
                                    <th scope="col">Frist</th>
                                    <th scope="col">Anzahl</th>
                                </tr>
                            </thead>
                            <tbody>
                                {loeschen.map((l) => (
                                    <tr key={l.was}>
                                        <th scope="row">{l.was}</th>
                                        <td>{l.frist}</td>
                                        <td className="zahlrechts">
                                            {l.anzahl}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                </section>
                {form.errors.werte ? (
                    <p className="fehlertext" role="alert">
                        {form.errors.werte}
                    </p>
                ) : null}
                <button
                    type="submit"
                    className="btn primaer mt-4"
                    disabled={form.processing}
                >
                    Speichern
                </button>
            </form>
        </div>
    );
}
