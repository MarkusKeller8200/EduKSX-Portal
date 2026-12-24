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
            <Head title="Benachrichtigungen" />
            <Kopf
                titel="Benachrichtigungen"
                unter="Auf dem Sperrbildschirm steht nur, dass es etwas Neues gibt, nie der Inhalt."
            />
            {push && schluessel ? (
                <Geraete schluessel={schluessel} geraete={geraete} />
            ) : (
                <p className="meldung">
                    Meldungen auf das Gerät sind an dieser Schule ausgeschaltet.
                </p>
            )}
            <section className="karte">
                <h2>Wie und wann</h2>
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
                                name="Meldungen auf meine Geräte"
                                an={form.data.notify_push}
                                aendern={(an) =>
                                    form.setData('notify_push', an)
                                }
                            />
                        ) : null}
                        <Haken
                            name="Hinweis per E-Mail, ohne Inhalt"
                            an={form.data.notify_mail}
                            aendern={(an) => form.setData('notify_mail', an)}
                        />
                    </div>
                    <fieldset>
                        <legend className="mb-1 font-medium">Ruhezeit</legend>
                        <div className="zeile">
                            <Eingabe
                                type="time"
                                name="Von"
                                wert={form.data.quiet_from}
                                aendern={(w) => form.setData('quiet_from', w)}
                                fehler={form.errors.quiet_from}
                            />
                            <Eingabe
                                type="time"
                                name="Bis"
                                wert={form.data.quiet_until}
                                aendern={(w) => form.setData('quiet_until', w)}
                                fehler={form.errors.quiet_until}
                            />
                        </div>
                        <p className="small muted mt-1">
                            In dieser Zeit bleibt das Gerät still. Leer heisst
                            keine Ruhezeit.
                        </p>
                    </fieldset>
                    <div>
                        <button
                            type="submit"
                            className="btn primaer"
                            disabled={form.processing}
                        >
                            Speichern
                        </button>
                    </div>
                </form>
            </section>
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
                    : 'Dieses Gerät liess sich nicht anmelden. Bitte später nochmals versuchen.',
            );
            setLaeuft(false);
        }
    };
    return (
        <section className="karte">
            <h2>Meldungen auf dieses Gerät</h2>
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
                                    <strong> (dieses Gerät)</strong>
                                ) : null}
                                <span className="small muted block">
                                    {`seit ${datum(g.seit)}`}
                                </span>
                            </span>
                            <button
                                type="button"
                                className="btn klein"
                                aria-label={`${g.name} entfernen`}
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
                                Entfernen
                            </button>
                        </li>
                    ))}
                </ul>
            ) : null}
            {moeglich ? (
                <div className="aktionen">
                    {dieses ? null : (
                        <button
                            type="button"
                            className="btn primaer"
                            disabled={laeuft}
                            onClick={() => void einschalten()}
                        >
                            Auf diesem Gerät einschalten
                        </button>
                    )}
                    {geraete.length ? (
                        <button
                            type="button"
                            className="btn"
                            onClick={() =>
                                router.post(
                                    '/konto/benachrichtigungen/test',
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Testmeldung senden
                        </button>
                    ) : null}
                </div>
            ) : (
                <p>
                    {istApple() && !istInstalliert()
                        ? 'Auf iPhone und iPad braucht es dafür die App: in Safari auf «Teilen» tippen, «Zum Home-Bildschirm» wählen und das Portal von dort öffnen.'
                        : 'Dieser Browser unterstützt keine Meldungen, oder die Verbindung ist nicht verschlüsselt (https).'}
                </p>
            )}
            {fehler ? (
                <p className="fehlertext mt-2" role="alert">
                    {fehler}
                </p>
            ) : null}
        </section>
    );
}
