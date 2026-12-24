import { Button, Card, Input, buttonClasses } from '@eduksx/ui';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Badge, Fakten, Kopf } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import NeuesPasswort from '@/components/neues-passwort';
import { type Passkey, PasskeyVerwaltung } from '@/components/passkeys';

export default function Konto({
    konto,
    passkeys,
}: {
    konto: { name: string; email: string; rolle: string; zweiFaktor: boolean };
    /** null: zuerst den zweiten Faktor einrichten */
    passkeys: Passkey[] | null;
}) {
    const { auth } = usePage().props;
    const passwort = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    return (
        <div>
            <Head title="Konto" />
            <Kopf
                titel="Konto"
                aktionen={
                    <Link
                        href="/abmelden"
                        method="post"
                        as="button"
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                        })}
                    >
                        Abmelden
                    </Link>
                }
            />
            <Card className="mb-4 px-5">
                <Fakten
                    paare={[
                        ['Name', konto.name],
                        ['E-Mail', konto.email],
                        ['Rolle', konto.rolle],
                        [
                            'Zweiter Faktor',
                            <>
                                {konto.zweiFaktor ? (
                                    <Badge
                                        cls="erfolg"
                                        sym="✓"
                                        text="eingerichtet"
                                    />
                                ) : (
                                    <Badge
                                        cls="warnung"
                                        sym="!"
                                        text="nicht eingerichtet"
                                    />
                                )}{' '}
                                <Link href="/konto/zwei-faktor">
                                    {konto.zweiFaktor
                                        ? 'verwalten'
                                        : 'einrichten'}
                                </Link>
                            </>,
                        ],
                    ]}
                />
                <p className="small muted mt-3">
                    Name und E-Mail ändert die Schulverwaltung.
                </p>
            </Card>
            {auth.user?.role === 'admin' ? null : (
                <Card className="mb-4 px-5">
                    <h2>Benachrichtigungen</h2>
                    <p className="mb-3">
                        Meldungen auf dieses Gerät, E-Mail und Ruhezeit.
                    </p>
                    <Link
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                        })}
                        href="/konto/benachrichtigungen"
                    >
                        Einstellen
                    </Link>
                </Card>
            )}
            {passkeys ? <PasskeyVerwaltung passkeys={passkeys} /> : null}
            <Card className="mb-4 px-5">
                <h2>Passwort ändern</h2>
                <form
                    className="formular"
                    onSubmit={(e) => {
                        e.preventDefault();
                        passwort.put('/konto/passwort', {
                            preserveScroll: true,
                            onFinish: () => passwort.reset(),
                        });
                    }}
                >
                    <Feld
                        name="Aktuelles Passwort"
                        fehler={passwort.errors.current_password}
                    >
                        {(m) => (
                            <Input
                                {...m}
                                type="password"
                                autoComplete="current-password"
                                value={passwort.data.current_password}
                                onChange={(e) =>
                                    passwort.setData(
                                        'current_password',
                                        e.target.value,
                                    )
                                }
                            />
                        )}
                    </Feld>
                    <NeuesPasswort
                        werte={passwort.data}
                        fehler={passwort.errors}
                        setzen={(feld, wert) => passwort.setData(feld, wert)}
                    />
                    <div>
                        <Button
                            type="submit"
                            variant="outline"
                            size="lg"
                            disabled={passwort.processing}
                        >
                            Passwort ändern
                        </Button>
                    </div>
                </form>
            </Card>
            <Card className="mb-4 px-5">
                <h2>Meine Daten</h2>
                <p>
                    Alles, was das Portal zu Ihrem Konto gespeichert hat, als
                    JSON-Datei. Passwort und Schlüssel sind nicht enthalten.
                </p>
                <a
                    className={buttonClasses({
                        variant: 'outline',
                        size: 'lg',
                    })}
                    href="/konto/meine-daten"
                >
                    Herunterladen
                </a>
            </Card>
        </div>
    );
}
