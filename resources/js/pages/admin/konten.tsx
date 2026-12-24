import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Kopf } from '@/components/bausteine';
import { Einmalig, Feld } from '@/components/formular';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Konto = {
    id: string;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    zweiFaktor: boolean;
    zuletzt: string | null;
};

export default function Konten({
    konten,
    rollen,
    link,
}: {
    konten: Konto[];
    rollen: Record<string, string>;
    link: { name: string; link: string } | null;
}) {
    const [offen, setOffen] = useState<string | null>(null);
    const konto = konten.find((k) => k.id === offen);
    return (
        <div>
            <Head title="Konten" />
            <Kopf
                titel="Konten"
                unter="Lehrpersonen und Administration brauchen einen zweiten Faktor. Welches Kind jemand sieht, steht unter Lernende."
                aktionen={
                    <button
                        type="button"
                        className="btn primaer"
                        onClick={() => setOffen('neu')}
                    >
                        Konto anlegen
                    </button>
                }
            />
            {link ? (
                <Einmalig titel={`Link für ${link.name}`} text={link.link}>
                    Der Link setzt das Passwort und gilt drei Tage. Bitte
                    persönlich weitergeben, er wird nur dieses eine Mal gezeigt.
                </Einmalig>
            ) : null}
            {offen === 'neu' || konto ? (
                <Formular
                    key={offen}
                    konto={konto}
                    rollen={rollen}
                    fertig={() => setOffen(null)}
                />
            ) : null}
            <Tabellenrahmen className="stapelt mt-4">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>E-Mail</th>
                            <th>Rolle</th>
                            <th>Status</th>
                            <th>Zuletzt angemeldet</th>
                            <th>
                                <span className="sr-only">Aktionen</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {konten.map((k) => (
                            <tr key={k.id}>
                                <td>{k.name}</td>
                                <td>{k.email}</td>
                                <td>{rollen[k.role]}</td>
                                <td>
                                    {k.is_active ? (
                                        <Badge
                                            cls="erfolg"
                                            sym="✓"
                                            text="aktiv"
                                        />
                                    ) : (
                                        <Badge
                                            cls="neutral"
                                            sym="○"
                                            text="gesperrt"
                                        />
                                    )}{' '}
                                    {k.zweiFaktor ||
                                    ['guardian', 'student'].includes(
                                        k.role,
                                    ) ? null : (
                                        <Badge
                                            cls="warnung"
                                            sym="!"
                                            text="ohne zweiten Faktor"
                                        />
                                    )}
                                </td>
                                <td>{k.zuletzt ?? 'nie'}</td>
                                <td>
                                    <button
                                        type="button"
                                        className="btn klein"
                                        aria-label={`${k.name} bearbeiten`}
                                        onClick={() => setOffen(k.id)}
                                    >
                                        Bearbeiten
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </div>
    );
}

function Formular({
    konto,
    rollen,
    fertig,
}: {
    konto?: Konto;
    rollen: Record<string, string>;
    fertig: () => void;
}) {
    const form = useForm({
        name: konto?.name ?? '',
        email: konto?.email ?? '',
        role: konto?.role ?? 'guardian',
        is_active: konto?.is_active ?? true,
    });
    const optionen = { preserveScroll: true, onSuccess: fertig };
    return (
        <section className="karte">
            <h2>{konto ? konto.name : 'Neues Konto'}</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    if (konto) {
                        form.put(`/admin/konten/${konto.id}`, optionen);
                    } else {
                        form.post('/admin/konten', optionen);
                    }
                }}
            >
                <div className="zeile">
                    <Feld name="Name" fehler={form.errors.name}>
                        {(m) => (
                            <input
                                {...m}
                                type="text"
                                autoFocus
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                    <Feld name="E-Mail" fehler={form.errors.email}>
                        {(m) => (
                            <input
                                {...m}
                                type="email"
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                </div>
                <Feld name="Rolle" fehler={form.errors.role}>
                    {(m) => (
                        <select
                            {...m}
                            value={form.data.role}
                            onChange={(e) =>
                                form.setData('role', e.target.value)
                            }
                        >
                            {Object.entries(rollen).map(([wert, text]) => (
                                <option key={wert} value={wert}>
                                    {text}
                                </option>
                            ))}
                        </select>
                    )}
                </Feld>
                {konto ? (
                    <label className="haken">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(e) =>
                                form.setData('is_active', e.target.checked)
                            }
                        />
                        Konto ist aktiv
                    </label>
                ) : null}
                <div className="aktionen">
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={form.processing}
                    >
                        {konto ? 'Speichern' : 'Anlegen und einladen'}
                    </button>{' '}
                    <button type="button" className="btn" onClick={fertig}>
                        Abbrechen
                    </button>{' '}
                    {konto?.is_active ? (
                        <button
                            type="button"
                            className="btn"
                            onClick={() =>
                                router.post(
                                    `/admin/konten/${konto.id}/einladung`,
                                    {},
                                    optionen,
                                )
                            }
                        >
                            Neuen Passwort-Link ausstellen
                        </button>
                    ) : null}{' '}
                    {konto ? (
                        <a
                            className="btn"
                            href={`/admin/konten/${konto.id}/daten`}
                            download
                        >
                            Auskunft herunterladen
                        </a>
                    ) : null}{' '}
                    {konto?.zweiFaktor ? (
                        <button
                            type="button"
                            className="btn gefahr"
                            onClick={() =>
                                router.delete(
                                    `/admin/konten/${konto.id}/zwei-faktor`,
                                    optionen,
                                )
                            }
                        >
                            Zweiten Faktor zurücksetzen
                        </button>
                    ) : null}
                </div>
            </form>
        </section>
    );
}
