import {
    Button,
    Card,
    Checkbox,
    Input,
    NativeSelect,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    buttonClasses,
} from '@eduksx/ui';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Kopf } from '@/components/bausteine';
import { Einmalig, Feld } from '@/components/formular';
import Tabelle from '@/components/tabelle';

type Konto = {
    id: string;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    zweiFaktor: boolean;
    /** Angekündigte Sperre, weil das Konto kein Kind sieht */
    sperre: string | null;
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
                    <Button size="lg" onClick={() => setOffen('neu')}>
                        Konto anlegen
                    </Button>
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
            <Tabelle className="stapelt mt-4">
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>E-Mail</TableHead>
                        <TableHead>Rolle</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>Zuletzt angemeldet</TableHead>
                        <TableHead>
                            <span className="sr-only">Aktionen</span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {konten.map((k) => (
                        <TableRow key={k.id}>
                            <TableCell>{k.name}</TableCell>
                            <TableCell>{k.email}</TableCell>
                            <TableCell>{rollen[k.role]}</TableCell>
                            <TableCell>
                                {k.is_active ? (
                                    <Badge cls="erfolg" sym="✓" text="aktiv" />
                                ) : (
                                    <Badge
                                        cls="neutral"
                                        sym="○"
                                        text="gesperrt"
                                    />
                                )}{' '}
                                {k.sperre ? (
                                    <Badge
                                        cls="warnung"
                                        sym="!"
                                        text={`ohne Kind, Sperre am ${k.sperre}`}
                                    />
                                ) : null}{' '}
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
                            </TableCell>
                            <TableCell>{k.zuletzt ?? 'nie'}</TableCell>
                            <TableCell>
                                <Button
                                    variant="outline"
                                    aria-label={`${k.name} bearbeiten`}
                                    onClick={() => setOffen(k.id)}
                                >
                                    Bearbeiten
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Tabelle>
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
        <Card className="mb-4 px-5">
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
                            <Input
                                {...m}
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
                            <Input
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
                        <NativeSelect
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
                        </NativeSelect>
                    )}
                </Feld>
                {konto ? (
                    <Checkbox
                        className="haken"
                        checked={form.data.is_active}
                        onChange={(e) =>
                            form.setData('is_active', e.target.checked)
                        }
                        label={'Konto ist aktiv'}
                    />
                ) : null}
                <div className="aktionen">
                    <Button type="submit" size="lg" disabled={form.processing}>
                        {konto ? 'Speichern' : 'Anlegen und einladen'}
                    </Button>{' '}
                    <Button variant="outline" size="lg" onClick={fertig}>
                        Abbrechen
                    </Button>{' '}
                    {konto?.is_active ? (
                        <Button
                            variant="outline"
                            size="lg"
                            onClick={() =>
                                router.post(
                                    `/admin/konten/${konto.id}/einladung`,
                                    {},
                                    optionen,
                                )
                            }
                        >
                            Neuen Passwort-Link ausstellen
                        </Button>
                    ) : null}{' '}
                    {konto ? (
                        <a
                            className={buttonClasses({
                                variant: 'outline',
                                size: 'lg',
                            })}
                            href={`/admin/konten/${konto.id}/daten`}
                            download
                        >
                            Auskunft herunterladen
                        </a>
                    ) : null}{' '}
                    {konto?.zweiFaktor ? (
                        <Button
                            variant="destructive"
                            size="lg"
                            onClick={() =>
                                router.delete(
                                    `/admin/konten/${konto.id}/zwei-faktor`,
                                    optionen,
                                )
                            }
                        >
                            Zweiten Faktor zurücksetzen
                        </Button>
                    ) : null}
                </div>
            </form>
        </Card>
    );
}
