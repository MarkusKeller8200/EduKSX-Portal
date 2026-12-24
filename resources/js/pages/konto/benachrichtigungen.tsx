import { Alert, Button, Card } from '@eduksx/ui';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Kopf } from '@/components/bausteine';
import { Eingabe, Haken } from '@/components/formular';
import { datum } from '@/lib/anzeige';
import {
    geraetename,
    istApple,
    istInstalliert,
    pushAusschalten,
    pushEinschalten,
    pushMoeglich,
} from '@/lib/app';
import { t } from '@/lib/sprache';

type Geraet = { id: string; name: string; seit: string; dieses: boolean };

export default function Benachrichtigungen({
    push,
    schluessel,
    geraete,
    einstellungen,
}: {
    push: boolean;
    schluessel: string | null;
    geraete: Geraet[];
    einstellungen: {
        notify_push: boolean;
        notify_mail: boolean;
        quiet_from: string | null;
        quiet_until: string | null;
    };
}) {
    const form = useForm({
        ...einstellungen,
        quiet_from: einstellungen.quiet_from ?? '',
        quiet_until: einstellungen.quiet_until ?? '',
    });
    return (
        <div className="lesetext">
            <Head title={t('Benachrichtigungen')} />
            <Kopf
                titel={t('Benachrichtigungen')}
                unter={t(
                    'Auf dem Sperrbildschirm steht nur, dass es etwas Neues gibt, nie der Inhalt.',
                )}
            />
            {push && schluessel ? (
                <Geraete schluessel={schluessel} geraete={geraete} />
            ) : (
                <Alert>
                    {t(
                        'Meldungen auf das Gerät sind an dieser Schule ausgeschaltet.',
                    )}
                </Alert>
            )}
            <Card className="mb-4 px-5">
                <h2>{t('Wie und wann')}</h2>
                <form
                    className="formular"
                    noValidate
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put('/konto/benachrichtigungen', {
                            preserveScroll: true,
                        });
                    }}
                >
                    <div>
                        {push ? (
                            <Haken
                                name={t('Meldungen auf meine Geräte')}
                                an={form.data.notify_push}
                                aendern={(an) =>
                                    form.setData('notify_push', an)
                                }
                            />
                        ) : null}
                        <Haken
                            name={t('Hinweis per E-Mail, ohne Inhalt')}
                            an={form.data.notify_mail}
                            aendern={(an) => form.setData('notify_mail', an)}
                        />
                    </div>
                    <fieldset>
                        <legend className="mb-1 font-medium">
                            {t('Ruhezeit')}
                        </legend>
                        <div className="zeile">
                            <Eingabe
                                type="time"
                                name={t('Von')}
                                wert={form.data.quiet_from}
                                aendern={(w) => form.setData('quiet_from', w)}
                                fehler={form.errors.quiet_from}
                            />
                            <Eingabe
                                type="time"
                                name={t('Bis')}
                                wert={form.data.quiet_until}
                                aendern={(w) => form.setData('quiet_until', w)}
                                fehler={form.errors.quiet_until}
                            />
                        </div>
                        <p className="small muted mt-1">
                            {t(
                                'In dieser Zeit bleibt das Gerät still. Leer heisst keine Ruhezeit.',
                            )}
                        </p>
                    </fieldset>
                    <div>
                        <Button
                            type="submit"
                            size="lg"
                            disabled={form.processing}
                        >
                            {t('Speichern')}
                        </Button>
                    </div>
                </form>
            </Card>
        </div>
    );
}

function Geraete({
    schluessel,
    geraete,
}: {
    schluessel: string;
    geraete: Geraet[];
}) {
    const [fehler, setFehler] = useState('');
    const [laeuft, setLaeuft] = useState(false);
    const moeglich = pushMoeglich();
    const dieses = geraete.some((g) => g.dieses);
    const einschalten = async () => {
        setFehler('');
        setLaeuft(true);
        try {
            const endpoint = await pushEinschalten(schluessel);
            router.post(
                '/konto/benachrichtigungen/geraete',
                { endpoint, label: geraetename() },
                {
                    preserveScroll: true,
                    onError: (e) => setFehler(Object.values(e).join(' ')),
                    onFinish: () => setLaeuft(false),
                },
            );
        } catch (e) {
            setFehler(
                e instanceof Error && e.name === 'Error'
                    ? e.message
                    : t(
                          'Dieses Gerät liess sich nicht anmelden. Bitte später nochmals versuchen.',
                      ),
            );
            setLaeuft(false);
        }
    };
    return (
        <Card className="mb-4 px-5">
            <h2>{t('Meldungen auf dieses Gerät')}</h2>
            {geraete.length ? (
                <ul className="mb-3">
                    {geraete.map((g) => (
                        <li
                            key={g.id}
                            className="flex flex-wrap items-center justify-between gap-2 py-1"
                        >
                            <span>
                                {g.name}
                                {g.dieses ? (
                                    <strong> {t('(dieses Gerät)')}</strong>
                                ) : null}
                                <span className="small muted block">
                                    {t('seit :seit', { seit: datum(g.seit) })}
                                </span>
                            </span>
                            <Button
                                variant="outline"
                                aria-label={t(':name entfernen', {
                                    name: g.name,
                                })}
                                onClick={() => {
                                    if (g.dieses) {
                                        void pushAusschalten().catch(
                                            () => undefined,
                                        );
                                    }
                                    router.delete(
                                        `/konto/benachrichtigungen/geraete/${g.id}`,
                                        { preserveScroll: true },
                                    );
                                }}
                            >
                                {t('Entfernen')}
                            </Button>
                        </li>
                    ))}
                </ul>
            ) : null}
            {moeglich ? (
                <div className="aktionen">
                    {dieses ? null : (
                        <Button
                            size="lg"
                            disabled={laeuft}
                            onClick={() => void einschalten()}
                        >
                            {t('Auf diesem Gerät einschalten')}
                        </Button>
                    )}
                    {geraete.length ? (
                        <Button
                            variant="outline"
                            size="lg"
                            onClick={() =>
                                router.post(
                                    '/konto/benachrichtigungen/test',
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('Testmeldung senden')}
                        </Button>
                    ) : null}
                </div>
            ) : (
                <p>
                    {istApple() && !istInstalliert()
                        ? t(
                              'Auf iPhone und iPad braucht es dafür die App: in Safari auf «Teilen» tippen, «Zum Home-Bildschirm» wählen und das Portal von dort öffnen.',
                          )
                        : t(
                              'Dieser Browser unterstützt keine Meldungen, oder die Verbindung ist nicht verschlüsselt (https).',
                          )}
                </p>
            )}
            {fehler ? (
                <p className="fehlertext mt-2" role="alert">
                    {fehler}
                </p>
            ) : null}
        </Card>
    );
}
