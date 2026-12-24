import { Input } from '@eduksx/ui';
import { Feld } from '@/components/formular';
import { t } from '@/lib/sprache';

type Werte = { password: string; password_confirmation: string };

export default function NeuesPasswort({
    werte,
    fehler,
    setzen,
}: {
    werte: Werte;
    fehler: { password?: string };
    setzen: (name: keyof Werte, wert: string) => void;
}) {
    return (
        <>
            <Feld
                name={t('Neues Passwort')}
                fehler={fehler.password}
                hinweis={t(
                    'Lang ist besser als kompliziert, zum Beispiel vier zufällige Wörter. Passwort-Manager sind willkommen.',
                )}
            >
                {(m) => (
                    <Input
                        {...m}
                        type="password"
                        autoComplete="new-password"
                        required
                        value={werte.password}
                        onChange={(e) => setzen('password', e.target.value)}
                    />
                )}
            </Feld>
            <Feld name={t('Neues Passwort wiederholen')}>
                {(m) => (
                    <Input
                        {...m}
                        type="password"
                        autoComplete="new-password"
                        required
                        value={werte.password_confirmation}
                        onChange={(e) =>
                            setzen('password_confirmation', e.target.value)
                        }
                    />
                )}
            </Feld>
        </>
    );
}
