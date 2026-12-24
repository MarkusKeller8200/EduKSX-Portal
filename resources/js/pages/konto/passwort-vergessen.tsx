import { Button, Input } from '@eduksx/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Feld } from '@/components/formular';
import { t } from '@/lib/sprache';

export default function PasswortVergessen() {
    const form = useForm({ email: '' });
    return (
        <div className="schmal">
            <Head title={t('Passwort vergessen')} />
            <h1>{t('Passwort vergessen')}</h1>
            <form
                className="formular mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/passwort-vergessen');
                }}
            >
                <Feld name="E-Mail" fehler={form.errors.email}>
                    {(m) => (
                        <Input
                            {...m}
                            type="email"
                            autoComplete="username"
                            required
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Link anfordern')}
                </Button>
                <Link href="/anmelden">{t('Zurück zur Anmeldung')}</Link>
            </form>
        </div>
    );
}
