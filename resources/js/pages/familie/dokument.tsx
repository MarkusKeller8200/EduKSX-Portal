import {
    Alert,
    Button,
    Card,
    Checkbox,
    Input,
    buttonClasses,
} from '@eduksx/ui';
import { Download } from '@eduksx/ui/lucide';
import { Head, Link, useForm } from '@inertiajs/react';
import Rueckfrage from '@/components/rueckfrage';
import { Fakten, Kopf, Stand } from '@/components/bausteine';
import { Feld, Wahl } from '@/components/formular';
import Unterschriftfeld from '@/components/unterschriftfeld';
import { frist } from '@/lib/anzeige';
import type { Anfrage } from '@/pages/familie/dokumente';
import { t } from '@/lib/sprache';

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
                {t('Alle Dokumente')}
            </Link>
            <Kopf
                titel={a.titel}
                unter={t('für :kind', { kind: a.kind })}
                aktionen={<Stand status={a.status} text={a.statusText} />}
            />
            {a.beschreibung ? (
                <p className="mb-4 whitespace-pre-line">{a.beschreibung}</p>
            ) : null}
            <Fakten
                paare={[
                    ...(a.frist && a.status === 'open'
                        ? ([[t('Frist'), frist(a.frist)]] as [string, string][])
                        : []),
                    [
                        t('Wer unterschreibt'),
                        a.alle
                            ? t('alle Sorgeberechtigten')
                            : t('eine sorgeberechtigte Person genügt'),
                    ],
                ]}
            />
            <iframe
                src={`${adresse}/datei`}
                title={t('Dokument :datei', { datei: datei })}
                className="pdfrahmen mt-4 hidden sm:block"
            />
            <p className="my-4">
                <a
                    href={`${adresse}/datei`}
                    target="_blank"
                    rel="noopener"
                    className={buttonClasses({
                        variant: 'outline',
                        size: 'lg',
                        className: 'w-full sm:w-auto',
                    })}
                >
                    <Download aria-hidden="true" />
                    {t('PDF öffnen')}
                </a>
            </p>
            {a.eigene ? (
                <Alert>
                    {a.eigene === 'signed'
                        ? t('Sie haben dieses Dokument unterschrieben. ')
                        : t('Sie haben die Unterschrift abgelehnt. ')}
                    <Link href={`${adresse}/nachweis`}>
                        {t('Nachweis ansehen')}
                    </Link>
                </Alert>
            ) : a.status === 'open' ? (
                a.stufe === 'simple' ? (
                    <Unterschreiben adresse={adresse} name={name} />
                ) : (
                    <Alert variant="warning">
                        {t(
                            'Dieses Dokument braucht eine Unterschrift mit EduKSX-Sign. Die Schule meldet sich, sobald das möglich ist.',
                        )}
                    </Alert>
                )
            ) : (
                <Alert>
                    {t(
                        'Diese Anfrage ist abgeschlossen. Sie müssen nichts mehr tun.',
                    )}
                </Alert>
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
        <Card className="mb-4 px-5">
            <h2>{t('Unterschreiben')}</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    senden('signed');
                }}
            >
                <Wahl
                    name={t('Wie möchten Sie unterschreiben?')}
                    wert={form.data.weg}
                    aendern={(weg) =>
                        form.setData({ ...form.data, weg, bild: null })
                    }
                    optionen={[
                        ['drawn', t('Mit dem Finger oder Stift')],
                        ['typed', t('Namen eintippen')],
                    ]}
                />
                {tippen ? (
                    <Feld
                        name={t('Ihr Name')}
                        fehler={form.errors.name}
                        hinweis={t('Wie im Konto: :name', { name: name })}
                    >
                        {(m) => (
                            <Input
                                {...m}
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
                <Checkbox
                    className="haken"
                    checked={form.data.gelesen}
                    onChange={(e) => form.setData('gelesen', e.target.checked)}
                    label={t(
                        'Ich habe das Dokument gelesen und bin einverstanden.',
                    )}
                />
                {form.errors.gelesen || form.errors.unterschrift ? (
                    <p className="fehlertext" role="alert">
                        {form.errors.gelesen ?? form.errors.unterschrift}
                    </p>
                ) : null}
                <div className="aktionen">
                    <Button
                        type="submit"
                        size="lg"
                        disabled={
                            form.processing ||
                            !form.data.gelesen ||
                            (tippen
                                ? form.data.name.trim() === ''
                                : form.data.bild === null)
                        }
                    >
                        {t('Unterschreiben')}
                    </Button>
                    <Rueckfrage
                        variant="outline"
                        size="lg"
                        disabled={form.processing}
                        frage={t('Unterschrift ablehnen?')}
                        folge={t(
                            'Die Schule wird informiert. Das lässt sich nicht zurücknehmen.',
                        )}
                        knopf={t('Ablehnen')}
                        tun={() => senden('declined')}
                    >
                        {t('Ablehnen')}
                    </Rueckfrage>
                </div>
                <p className="small muted">
                    {t(
                        'Einfache elektronische Unterschrift. Festgehalten werden Name, Zeitpunkt, Unterschrift und die Prüfsumme des Dokuments.',
                    )}
                </p>
            </form>
        </Card>
    );
}
