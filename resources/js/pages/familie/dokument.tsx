import { Download } from '@eduksx/ui/lucide';
import { Head, Link, useForm } from '@inertiajs/react';
import { Fakten, Kopf, Stand } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import Unterschriftfeld from '@/components/unterschriftfeld';
import { frist } from '@/lib/anzeige';
import type { Anfrage } from '@/pages/familie/dokumente';

export default function Dokument({
    anfrage: a,
    name,
    datei,
}: {
    anfrage: Anfrage;
    name: string;
    datei: string;
}) {
    const adresse = `/dokumente/${a.id}`;
    return (
        <>
            <Head title={a.titel} />
            <Link href="/dokumente" className="textlink">
                Alle Dokumente
            </Link>
            <Kopf
                titel={a.titel}
                unter={`für ${a.kind}`}
                aktionen={<Stand status={a.status} text={a.statusText} />}
            />
            {a.beschreibung ? (
                <p className="mb-4 whitespace-pre-line">{a.beschreibung}</p>
            ) : null}
            <Fakten
                paare={[
                    ...(a.frist && a.status === 'open'
                        ? ([['Frist', frist(a.frist)]] as [string, string][])
                        : []),
                    [
                        'Wer unterschreibt',
                        a.alle
                            ? 'alle Sorgeberechtigten'
                            : 'eine sorgeberechtigte Person genügt',
                    ],
                ]}
            />
            <iframe
                src={`${adresse}/datei`}
                title={`Dokument ${datei}`}
                className="pdfrahmen mt-4 hidden sm:block"
            />
            <p className="my-4">
                <a
                    href={`${adresse}/datei`}
                    target="_blank"
                    rel="noopener"
                    className="btn breit sm:w-auto"
                >
                    <Download aria-hidden="true" />
                    PDF öffnen
                </a>
            </p>
            {a.eigene ? (
                <p className="meldung">
                    {a.eigene === 'signed'
                        ? 'Sie haben dieses Dokument unterschrieben. '
                        : 'Sie haben die Unterschrift abgelehnt. '}
                    <Link href={`${adresse}/nachweis`}>Nachweis ansehen</Link>
                </p>
            ) : a.status === 'open' ? (
                a.stufe === 'simple' ? (
                    <Unterschreiben adresse={adresse} name={name} />
                ) : (
                    <p className="meldung warnung">
                        Dieses Dokument braucht eine Unterschrift mit
                        EduKSX-Sign. Die Schule meldet sich, sobald das möglich
                        ist.
                    </p>
                )
            ) : (
                <p className="meldung">
                    Diese Anfrage ist abgeschlossen. Sie müssen nichts mehr tun.
                </p>
            )}
        </>
    );
}

function Unterschreiben({ adresse, name }: { adresse: string; name: string }) {
    const form = useForm<{
        entscheid: string;
        weg: string;
        bild: string | null;
        name: string;
        gelesen: boolean;
        unterschrift?: string;
    }>({
        entscheid: 'signed',
        weg: 'drawn',
        bild: null,
        name: '',
        gelesen: false,
    });
    const tippen = form.data.weg === 'typed';
    const senden = (entscheid: string) => {
        form.transform((daten) => ({
            ...daten,
            entscheid,
            bild: tippen || entscheid === 'declined' ? null : daten.bild,
        }));
        form.post(adresse, { preserveScroll: true });
    };
    return (
        <section className="karte">
            <h2>Unterschreiben</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    senden('signed');
                }}
            >
                <fieldset>
                    <legend className="mb-1 font-medium">
                        Wie möchten Sie unterschreiben?
                    </legend>
                    <div className="wahlgruppe">
                        {[
                            ['drawn', 'Mit dem Finger oder Stift'],
                            ['typed', 'Namen eintippen'],
                        ].map(([wert, text]) => (
                            <label key={wert} className="wahl">
                                <input
                                    type="radio"
                                    name="weg"
                                    checked={form.data.weg === wert}
                                    onChange={() =>
                                        form.setData({
                                            ...form.data,
                                            weg: wert,
                                            bild: null,
                                        })
                                    }
                                />
                                {text}
                            </label>
                        ))}
                    </div>
                </fieldset>
                {tippen ? (
                    <Feld
                        name="Ihr Name"
                        fehler={form.errors.name}
                        hinweis={`Wie im Konto: ${name}`}
                    >
                        {(m) => (
                            <input
                                {...m}
                                type="text"
                                autoComplete="name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                ) : (
                    <Unterschriftfeld
                        aendern={(bild) => form.setData('bild', bild)}
                    />
                )}
                <label className="haken">
                    <input
                        type="checkbox"
                        checked={form.data.gelesen}
                        onChange={(e) =>
                            form.setData('gelesen', e.target.checked)
                        }
                    />
                    Ich habe das Dokument gelesen und bin einverstanden.
                </label>
                {form.errors.gelesen || form.errors.unterschrift ? (
                    <p className="fehlertext" role="alert">
                        {form.errors.gelesen ?? form.errors.unterschrift}
                    </p>
                ) : null}
                <div className="aktionen">
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={
                            form.processing ||
                            !form.data.gelesen ||
                            (tippen
                                ? form.data.name.trim() === ''
                                : form.data.bild === null)
                        }
                    >
                        Unterschreiben
                    </button>
                    <button
                        type="button"
                        className="btn"
                        disabled={form.processing}
                        onClick={() => {
                            if (
                                window.confirm(
                                    'Unterschrift ablehnen? Die Schule wird informiert.',
                                )
                            ) {
                                senden('declined');
                            }
                        }}
                    >
                        Ablehnen
                    </button>
                </div>
                <p className="small muted">
                    Einfache elektronische Unterschrift. Festgehalten werden
                    Name, Zeitpunkt, Unterschrift und die Prüfsumme des
                    Dokuments.
                </p>
            </form>
        </section>
    );
}
