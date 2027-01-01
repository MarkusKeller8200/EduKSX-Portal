import { Button, Card, Input } from '@eduksx/ui';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { datum } from '@/lib/anzeige';
import { t } from '@/lib/sprache';

export type Freigabe = {
    id: string;
    name: string;
    seit: string | null;
    /** false: Konto gesperrt oder Beziehung beendet */
    moeglich: boolean;
};

/** Volljährige geben ihren Eltern den Zugang frei: je Person, freiwillig und jederzeit widerrufbar (F5). */
export default function Freigaben({ freigaben }: { freigaben: Freigabe[] }) {
    const [offen, setOffen] = useState<string | null>(null);
    return (
        <Card className="mb-4 px-5" id="freigaben">
            <h2>{t('Zugang für Eltern')}</h2>
            <p>
                {t(
                    'Sie sind volljährig. Ihre Eltern sehen Ihre Angaben nur, wenn Sie das wollen. Die Freigabe ist freiwillig, gilt je Person und lässt sich jederzeit widerrufen.',
                )}
            </p>
            <p className="small muted">
                {t(
                    'Mit der Freigabe liest die Person Absenzen mit Grund, Noten, Journal und Aufgaben, auch frühere. Melden und unterschreiben können nur Sie. Nachrichten bleiben privat. Was die Person vor einem Widerruf gelesen hat, bleibt ihr bekannt.',
                )}
            </p>
            {freigaben.length ? (
                <ul className="my-3 grid gap-4">
                    {freigaben.map((f) => (
                        <li key={f.id}>
                            <div className="flex flex-wrap items-center gap-3">
                                <strong>{f.name}</strong>
                                {f.seit ? (
                                    <Badge
                                        cls="info"
                                        sym="✓"
                                        text={t('Zugang frei seit :datum', {
                                            datum: datum(f.seit),
                                        })}
                                    />
                                ) : (
                                    <Badge
                                        cls="neutral"
                                        sym="○"
                                        text={t('kein Zugang')}
                                    />
                                )}
                                {f.seit ? (
                                    <Button
                                        variant="outline"
                                        size="lg"
                                        aria-label={t(
                                            'Freigabe für :name widerrufen',
                                            { name: f.name },
                                        )}
                                        onClick={() =>
                                            router.delete(
                                                `/konto/freigaben/${f.id}`,
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {t('Widerrufen')}
                                    </Button>
                                ) : f.moeglich && offen !== f.id ? (
                                    <Button
                                        variant="outline"
                                        size="lg"
                                        aria-label={t(
                                            'Zugang für :name freigeben',
                                            { name: f.name },
                                        )}
                                        onClick={() => setOffen(f.id)}
                                    >
                                        {t('Freigeben')}
                                    </Button>
                                ) : null}
                            </div>
                            {f.moeglich ? null : (
                                <p className="small muted">
                                    {t(
                                        'Diese Person hat zurzeit kein offenes Konto. Auskunft gibt die Schulverwaltung.',
                                    )}
                                </p>
                            )}
                            {offen === f.id && !f.seit ? (
                                <Erteilen
                                    freigabe={f}
                                    fertig={() => setOffen(null)}
                                />
                            ) : null}
                        </li>
                    ))}
                </ul>
            ) : (
                <p>
                    {t(
                        'Mit Ihnen ist im Portal zurzeit kein Elternteil verbunden.',
                    )}
                </p>
            )}
        </Card>
    );
}

function Erteilen({
    freigabe,
    fertig,
}: {
    freigabe: Freigabe;
    fertig: () => void;
}) {
    const form = useForm({ passwort: '' });
    return (
        <form
            className="formular mt-3"
            onSubmit={(e) => {
                e.preventDefault();
                form.post(`/konto/freigaben/${freigabe.id}`, {
                    preserveScroll: true,
                    onSuccess: fertig,
                    onFinish: () => form.reset(),
                });
            }}
        >
            <Feld
                name={t('Ihr Passwort')}
                hinweis={t('Damit nur Sie selbst zustimmen können.')}
                fehler={form.errors.passwort}
            >
                {(m) => (
                    <Input
                        {...m}
                        type="password"
                        autoFocus
                        autoComplete="current-password"
                        value={form.data.passwort}
                        onChange={(e) =>
                            form.setData('passwort', e.target.value)
                        }
                    />
                )}
            </Feld>
            <div className="aktionen">
                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Zugang für :name freigeben', { name: freigabe.name })}
                </Button>{' '}
                <Button variant="outline" size="lg" onClick={fertig}>
                    {t('Abbrechen')}
                </Button>
            </div>
        </form>
    );
}
