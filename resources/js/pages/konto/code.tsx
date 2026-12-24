import { Button, Input } from '@eduksx/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Feld } from '@/components/formular';
import { t } from '@/lib/sprache';

/** Zweiter Schritt der Anmeldung */
export default function Code({ konto }: { konto: string }) {
    const form = useForm({ code: '' });
    return (
        <div className="schmal">
            <Head title={t('Code eingeben')} />
            <h1>{t('Code eingeben')}</h1>
            <p className="muted">
                {t('Anmeldung als :konto', { konto: konto })}
            </p>
            <form
                className="formular mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/anmelden/code', {
                        onError: () => form.reset('code'),
                    });
                }}
            >
                <Feld
                    name={t('Code')}
                    fehler={form.errors.code}
                    hinweis={t(
                        'Aus der Authenticator-App oder ein Wiederherstellungscode',
                    )}
                >
                    {(m) => (
                        <Input
                            {...m}
                            autoComplete="one-time-code"
                            required
                            autoFocus
                            value={form.data.code}
                            onChange={(e) =>
                                form.setData('code', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Weiter')}
                </Button>
                <Link href="/anmelden">
                    {t('Mit einem anderen Konto anmelden')}
                </Link>
            </form>
        </div>
    );
}
