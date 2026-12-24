import { Button } from '@eduksx/ui';
import { Head, useForm } from '@inertiajs/react';
import NeuesPasswort from '@/components/neues-passwort';
import Sprachwahl from '@/components/sprachwahl';
import { t } from '@/lib/sprache';

export default function PasswortSetzen({
    token,
    email,
    einladung,
}: {
    token: string;
    email: string;
    einladung: boolean;
}) {
    const form = useForm({
        token,
        email,
        einladung,
        password: '',
        password_confirmation: '',
    });
    return (
        <div className="schmal">
            <Head title={t('Passwort setzen')} />
            <Sprachwahl />
            <h1>{t('Passwort setzen')}</h1>
            <p className="muted">{t('Konto :email', { email: email })}</p>
            <form
                className="formular mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/passwort-setzen', {
                        onError: () =>
                            form.reset('password', 'password_confirmation'),
                    });
                }}
            >
                <NeuesPasswort
                    werte={form.data}
                    fehler={form.errors}
                    setzen={(name, wert) => form.setData(name, wert)}
                />
                {form.errors.email ? (
                    <p className="fehlertext" role="alert">
                        {form.errors.email}
                    </p>
                ) : null}
                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Speichern')}
                </Button>
            </form>
        </div>
    );
}
