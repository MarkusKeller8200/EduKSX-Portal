import { Button, Input } from '@eduksx/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Feld } from '@/components/formular';
import { MitPasskeyAnmelden } from '@/components/passkeys';
import Sprachwahl from '@/components/sprachwahl';
import { t } from '@/lib/sprache';

export default function Anmelden({
    passwortVergessen,
    demo,
}: {
    passwortVergessen: boolean;
    /** Zugänge des Demobetriebs, sonst leer */
    demo: { name: string; email: string }[];
}) {
    const form = useForm({ email: '', password: '' });
    return (
        <div className="schmal">
            <Head title={t('Anmelden')} />
            <Sprachwahl />
            <h1>{t('Anmelden')}</h1>
            <p className="muted">
                {t('Mit den Angaben aus der Einladung Ihrer Schule.')}
            </p>
            <form
                className="formular mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/anmelden', {
                        onFinish: () => form.reset('password'),
                    });
                }}
            >
                <Feld name="E-Mail" fehler={form.errors.email}>
                    {(m) => (
                        <Input
                            {...m}
                            type="email"
                            autoComplete="username"
                            required
                            autoFocus
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <Feld name={t('Passwort')} fehler={form.errors.password}>
                    {(m) => (
                        <Input
                            {...m}
                            type="password"
                            autoComplete="current-password"
                            required
                            value={form.data.password}
                            onChange={(e) =>
                                form.setData('password', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <Button
                    type="submit"
                    size="lg"
                    className="w-full"
                    disabled={form.processing}
                >
                    {t('Anmelden')}
                </Button>
                {passwortVergessen ? (
                    <Link href="/passwort-vergessen">
                        {t('Passwort vergessen?')}
                    </Link>
                ) : (
                    <p className="small muted">
                        {t(
                            'Passwort vergessen? Die Schulverwaltung stellt einen neuen Link aus.',
                        )}
                    </p>
                )}
            </form>
            <MitPasskeyAnmelden />
            {demo.length ? (
                <section className="mt-6" aria-labelledby="demo">
                    <h2 id="demo">{t('Zugänge zum Ausprobieren')}</h2>
                    <p className="small muted mb-2">
                        {t('Alle mit dem Passwort')}{' '}
                        <code>portal-demo-2026</code>
                        {t('. Antippen füllt das Formular aus.')}
                    </p>
                    <ul className="liste">
                        {demo.map((d) => (
                            <li key={d.email}>
                                <button
                                    type="button"
                                    className="eintrag"
                                    onClick={() =>
                                        form.setData({
                                            email: d.email,
                                            password: 'portal-demo-2026',
                                        })
                                    }
                                >
                                    <span className="text">
                                        <span className="titel block">
                                            {d.name}
                                        </span>
                                        <span className="small muted">
                                            {d.email}
                                        </span>
                                    </span>
                                </button>
                            </li>
                        ))}
                    </ul>
                </section>
            ) : null}
        </div>
    );
}
