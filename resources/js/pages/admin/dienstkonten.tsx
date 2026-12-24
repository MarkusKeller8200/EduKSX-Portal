import {
    Button,
    Card,
    Checkbox,
    Input,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Head, router, useForm } from '@inertiajs/react';
import { Badge, Kopf } from '@/components/bausteine';
import { Einmalig, Feld } from '@/components/formular';
import Tabelle from '@/components/tabelle';

type Dienstkonto = {
    id: string;
    name: string;
    purpose: string;
    aktiv: boolean;
    scopes: string[];
    schluessel: {
        id: string;
        name: string;
        anfang: string;
        bis: string;
        zuletzt: string | null;
        gueltig: boolean;
    }[];
};

export default function Dienstkonten({
    konten,
    rechte,
    maxTage,
    neu,
}: {
    konten: Dienstkonto[];
    rechte: Record<string, string>;
    maxTage: number;
    neu: string | null;
}) {
    const form = useForm({
        name: '',
        purpose: '',
        scopes: [] as string[],
    });
    return (
        <div>
            <Head title="Dienstkonten" />
            <Kopf
                titel="Dienstkonten"
                unter="Zugänge für Programme wie EduKSX-Registry oder die Schulverwaltung. Bitte nur die Rechte erteilen, die das Programm braucht."
            />
            {neu ? (
                <Einmalig titel="Neuer Schlüssel" text={neu}>
                    Bitte jetzt sicher ablegen. Er wird nur dieses eine Mal
                    gezeigt.
                </Einmalig>
            ) : null}
            {konten.map((k) => (
                <Card key={k.id} className="mb-4 px-5">
                    <h2>
                        {k.name}{' '}
                        {k.aktiv ? (
                            <Badge cls="erfolg" sym="✓" text="aktiv" />
                        ) : (
                            <Badge cls="neutral" sym="○" text="gesperrt" />
                        )}
                    </h2>
                    <p>{k.purpose}</p>
                    <ul className="small muted">
                        {k.scopes.map((s) => (
                            <li key={s}>{rechte[s] ?? s}</li>
                        ))}
                    </ul>
                    {k.schluessel.length ? (
                        <Tabelle>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Schlüssel</TableHead>
                                    <TableHead>Anfang</TableHead>
                                    <TableHead>Gültig bis</TableHead>
                                    <TableHead>Zuletzt benutzt</TableHead>
                                    <TableHead>
                                        <span className="sr-only">
                                            Aktionen
                                        </span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {k.schluessel.map((s) => (
                                    <TableRow key={s.id}>
                                        <TableCell>{s.name}</TableCell>
                                        <TableCell>
                                            <code>{`${s.anfang}…`}</code>
                                        </TableCell>
                                        <TableCell>{s.bis}</TableCell>
                                        <TableCell>
                                            {s.zuletzt ?? 'nie'}
                                        </TableCell>
                                        <TableCell>
                                            {s.gueltig ? (
                                                <Button
                                                    variant="destructive"
                                                    onClick={() =>
                                                        router.delete(
                                                            `/admin/dienstkonten/schluessel/${s.id}`,
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    Widerrufen
                                                </Button>
                                            ) : (
                                                'ungültig'
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Tabelle>
                    ) : null}
                    {k.aktiv ? (
                        <Schluessel konto={k} maxTage={maxTage} />
                    ) : null}
                    <Button
                        variant="outline"
                        onClick={() =>
                            router.put(
                                `/admin/dienstkonten/${k.id}`,
                                { aktiv: !k.aktiv },
                                { preserveScroll: true },
                            )
                        }
                    >
                        {k.aktiv ? 'Sperren' : 'Entsperren'}
                    </Button>
                </Card>
            ))}
            <Card className="mb-4 px-5">
                <h2>Dienstkonto anlegen</h2>
                <form
                    className="formular"
                    noValidate
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/admin/dienstkonten', {
                            preserveScroll: true,
                            onSuccess: () => form.reset(),
                        });
                    }}
                >
                    <Feld name="Name" fehler={form.errors.name}>
                        {(m) => (
                            <Input
                                {...m}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                    <Feld name="Zweck" fehler={form.errors.purpose}>
                        {(m) => (
                            <Input
                                {...m}
                                value={form.data.purpose}
                                onChange={(e) =>
                                    form.setData('purpose', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                    <fieldset>
                        <legend className="font-medium">Rechte</legend>
                        {Object.entries(rechte).map(([wert, text]) => (
                            <Checkbox
                                key={wert}
                                className="haken"
                                checked={form.data.scopes.includes(wert)}
                                onChange={(e) =>
                                    form.setData(
                                        'scopes',
                                        e.target.checked
                                            ? [...form.data.scopes, wert]
                                            : form.data.scopes.filter(
                                                  (s) => s !== wert,
                                              ),
                                    )
                                }
                                label={text}
                            />
                        ))}
                        {form.errors.scopes ? (
                            <p className="fehlertext" role="alert">
                                {form.errors.scopes}
                            </p>
                        ) : null}
                    </fieldset>
                    <div>
                        <Button
                            type="submit"
                            size="lg"
                            disabled={form.processing}
                        >
                            Anlegen
                        </Button>
                    </div>
                </form>
            </Card>
        </div>
    );
}

function Schluessel({
    konto,
    maxTage,
}: {
    konto: Dienstkonto;
    maxTage: number;
}) {
    const form = useForm({ name: '', days: 90 });
    return (
        <form
            className="formzeile mt-3"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                form.post(`/admin/dienstkonten/${konto.id}/schluessel`, {
                    onSuccess: () => form.reset(),
                });
            }}
        >
            <Feld name="Neuer Schlüssel" fehler={form.errors.name}>
                {(m) => (
                    <Input
                        {...m}
                        placeholder="z. B. Registry 2027"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                )}
            </Feld>
            <Feld name="Tage gültig" fehler={form.errors.days}>
                {(m) => (
                    <Input
                        {...m}
                        type="number"
                        min={1}
                        max={maxTage}
                        value={form.data.days}
                        onChange={(e) =>
                            form.setData('days', Number(e.target.value))
                        }
                    />
                )}
            </Feld>
            <Button
                type="submit"
                variant="outline"
                size="lg"
                disabled={form.processing}
            >
                Schlüssel ausstellen
            </Button>
        </form>
    );
}
