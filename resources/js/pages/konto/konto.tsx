import { Button, Card, Input, buttonClasses } from '@eduksx/ui';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Badge, Fakten, Kopf } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import Freigaben, { type Freigabe } from '@/components/freigaben';
import MeineRechte, { type Rechte } from '@/components/meine-rechte';
import NeuesPasswort from '@/components/neues-passwort';
import { type Passkey, PasskeyVerwaltung } from '@/components/passkeys';
import Sprachwahl from '@/components/sprachwahl';
import { t } from '@/lib/sprache';

export default function Konto({
    konto,
    passkeys,
    rechte,
    freigaben,
}: {
    konto: { name: string; email: string; rolle: string; zweiFaktor: boolean };
    /** null: zuerst den zweiten Faktor einrichten */
    passkeys: Passkey[] | null;
    rechte: Rechte;
    /** null: nicht volljährig oder keine lernende Person */
    freigaben: Freigabe[] | null;
}) {
    const { auth, sprachen } = usePage().props;
    const passwort = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    return (
        <div>
            <Head title={t('Konto')} />
            <Kopf
                titel={t('Konto')}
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
                        {t('Abmelden')}
                    </Link>
                }
            />
            <Card className="mb-4 px-5">
                <Fakten
                    paare={[
                        [t('Name'), konto.name],
                        ['E-Mail', konto.email],
                        [t('Rolle'), konto.rolle],
                        [
                            t('Zweiter Faktor'),
                            <>
                                {konto.zweiFaktor ? (
                                    <Badge
                                        cls="erfolg"
                                        sym="✓"
                                        text={t('eingerichtet')}
                                    />
                                ) : (
                                    <Badge
                                        cls="warnung"
                                        sym="!"
                                        text={t('nicht eingerichtet')}
                                    />
                                )}{' '}
                                <Link href="/konto/zwei-faktor">
                                    {konto.zweiFaktor
                                        ? t('verwalten')
                                        : t('einrichten')}
                                </Link>
                            </>,
                        ],
                    ]}
                />
                <p className="small muted mt-3">
                    {t('Name und E-Mail ändert die Schulverwaltung.')}
                </p>
            </Card>
            {Object.keys(sprachen).length ? (
                <Card className="mb-4 px-5">
                    <h2>{t('Sprache')}</h2>
                    <Sprachwahl />
                    <p className="small muted">
                        {t(
                            'Die Übersetzung ist eine Hilfe. Im Zweifel gilt der deutsche Text. Einträge und Nachrichten der Schule bleiben in ihrer Sprache.',
                        )}
                    </p>
                </Card>
            ) : null}
            {freigaben ? <Freigaben freigaben={freigaben} /> : null}
            <MeineRechte rechte={rechte} rolle={konto.rolle} />
            {auth.user?.role === 'admin' ? null : (
                <Card className="mb-4 px-5">
                    <h2>{t('Benachrichtigungen')}</h2>
                    <p className="mb-3">
                        {t('Meldungen auf dieses Gerät, E-Mail und Ruhezeit.')}
                    </p>
                    <Link
                        className={buttonClasses({
                            variant: 'outline',
                            size: 'lg',
                        })}
                        href="/konto/benachrichtigungen"
                    >
                        {t('Einstellen')}
                    </Link>
                </Card>
            )}
            {passkeys ? <PasskeyVerwaltung passkeys={passkeys} /> : null}
            <Card className="mb-4 px-5">
                <h2>{t('Passwort ändern')}</h2>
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
                        name={t('Aktuelles Passwort')}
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
                            {t('Passwort ändern')}
                        </Button>
                    </div>
                </form>
            </Card>
            <Card className="mb-4 px-5">
                <h2>{t('Meine Daten')}</h2>
                <p>
                    {t(
                        'Alles, was das Portal zu Ihrem Konto gespeichert hat, als JSON-Datei. Passwort und Schlüssel sind nicht enthalten.',
                    )}
                </p>
                <a
                    className={buttonClasses({
                        variant: 'outline',
                        size: 'lg',
                    })}
                    href="/konto/meine-daten"
                >
                    {t('Herunterladen')}
                </a>
            </Card>
        </div>
    );
}
