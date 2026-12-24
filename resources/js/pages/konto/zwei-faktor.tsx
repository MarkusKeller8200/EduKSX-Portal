import { Button, Alert, Input, buttonClasses } from '@eduksx/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Feld } from '@/components/formular';
import { type Passkey, PasskeyVerwaltung } from '@/components/passkeys';
import QrCode from '@/components/qr-code';
import { t } from '@/lib/sprache';

export default function ZweiFaktor({
    eingerichtet,
    pflicht,
    passkeys,
    nurApp,
    ziel,
    schluessel,
    uri,
    codes,
    verbleibend,
}: {
    eingerichtet: boolean;
    pflicht: boolean;
    passkeys: Passkey[];
    /** Diese Rolle braucht zwingend die App, ein Passkey genügt nicht */
    nurApp: boolean;
    ziel: string;
    schluessel: string | null;
    uri: string | null;
    codes: string[] | null;
    verbleibend: number;
}) {
    const form = useForm({ code: '' });
    return (
        <div>
            <Head title={t('Zweiter Faktor')} />
            <h1>{t('Zweiter Faktor')}</h1>
            {codes ? (
                <Alert variant="warning">
                    <h2>{t('Wiederherstellungscodes')}</h2>
                    <p>
                        {t(
                            'Jetzt ausdrucken oder im Passwort-Manager ablegen. Jeder Code gilt einmal, falls das Handy fehlt. Sie werden nur dieses eine Mal gezeigt.',
                        )}
                    </p>
                    <ul className="grid grid-cols-2 gap-1">
                        {codes.map((c) => (
                            <li key={c}>
                                <code>{c}</code>
                            </li>
                        ))}
                    </ul>
                    <p className="mt-3">
                        <Link
                            className={buttonClasses({ size: 'lg' })}
                            href={ziel}
                        >
                            {t('Weiter')}
                        </Link>
                    </p>
                </Alert>
            ) : null}
            {nurApp || eingerichtet ? null : (
                <>
                    <p className="my-3">
                        {pflicht
                            ? t(
                                  'Ihr Konto sieht Angaben vieler Lernender und braucht darum einen zweiten Schritt beim Anmelden. ',
                              )
                            : ''}
                        {t(
                            'Am einfachsten ist ein Passkey. Als Alternative geht eine Authenticator-App.',
                        )}
                    </p>
                    <PasskeyVerwaltung passkeys={passkeys} />
                    <h2>{t('Oder mit einer Authenticator-App')}</h2>
                </>
            )}
            {eingerichtet ? (
                <p>
                    {t(
                        'Der zweite Faktor ist eingerichtet. Noch :verbleibend Wiederherstellungscodes sind gültig.',
                        { verbleibend: verbleibend },
                    )}
                </p>
            ) : (
                <>
                    <p>
                        {pflicht && nurApp
                            ? t('Dieses Konto braucht einen zweiten Faktor. ')
                            : ''}
                        {t(
                            'Mit einer Authenticator-App, zum Beispiel Microsoft Authenticator, Google Authenticator oder einem Passwort-Manager, diesen Code scannen:',
                        )}
                    </p>
                    {uri ? (
                        <QrCode
                            value={uri}
                            label={t('QR-Code für die Authenticator-App')}
                        />
                    ) : null}
                    <p>
                        {t('Oder den Schlüssel von Hand eingeben:')}{' '}
                        <code>{schluessel}</code>
                    </p>
                </>
            )}
            <form
                className="formular mt-4 rounded-xl border bg-card p-5"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(
                        eingerichtet
                            ? '/konto/zwei-faktor/codes'
                            : '/konto/zwei-faktor',
                        { onFinish: () => form.reset('code') },
                    );
                }}
            >
                <Feld
                    name={
                        eingerichtet
                            ? t(
                                  'Neue Wiederherstellungscodes: aktueller Code aus der App',
                              )
                            : t('Code aus der App')
                    }
                    fehler={form.errors.code}
                >
                    {(m) => (
                        <Input
                            {...m}
                            autoComplete="one-time-code"
                            required
                            value={form.data.code}
                            onChange={(e) =>
                                form.setData('code', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <div>
                    <Button
                        type="submit"
                        size="lg"
                        variant={eingerichtet ? 'outline' : 'default'}
                        disabled={form.processing}
                    >
                        {eingerichtet
                            ? t('Neue Codes erzeugen')
                            : t('Einrichten')}
                    </Button>
                </div>
            </form>
        </div>
    );
}
