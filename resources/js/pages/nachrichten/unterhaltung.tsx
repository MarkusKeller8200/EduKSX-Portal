import { Alert, Button } from '@eduksx/ui';
import { Head, Link, useForm, usePoll } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import {
    type Anhang,
    Anhangliste,
    Dateiwahl,
    dateifehler,
} from '@/components/anhaenge';
import { Kopf } from '@/components/bausteine';
import { Textfeld } from '@/components/formular';
import {
    Antworten,
    Auswertung,
    type Auswertungsdaten,
    type Frage,
} from '@/components/umfrage';
import { anzahl, zeitpunkt } from '@/lib/anzeige';
import { t } from '@/lib/sprache';

type Nachricht = {
    id: string;
    eigene: boolean;
    von: string;
    text: string;
    am: string;
    anhaenge: Anhang[];
};

export default function Unterhaltung({
    kopf,
    nachrichten,
    darfAntworten,
    gelesen,
    anhaenge,
    frage,
    auswertung,
}: {
    kopf: {
        id: string;
        art: string;
        betreff: string;
        mit: string;
        kind: string | null;
    };
    nachrichten: Nachricht[];
    darfAntworten: boolean;
    gelesen: { gelesen: number; von: number } | null;
    /** Dateien anhängen ist eingeschaltet */
    anhaenge: boolean;
    /** Umfrage oder Termine: für die angefragte Person */
    frage: Frage | null;
    /** … und für die Lehrperson, die gefragt hat */
    auswertung: Auswertungsdaten | null;
}) {
    const form = useForm({ body: '', dateien: [] as File[] });
    const fehler = form.errors as Record<string, string | undefined>;
    const ende = useRef<HTMLDivElement>(null);
    // Neue Antworten erscheinen ohne Neuladen; im Hintergrund fragt der Browser seltener
    usePoll(20_000, { only: ['nachrichten', 'gelesen', 'offen'] });
    useEffect(() => {
        ende.current?.scrollIntoView({ block: 'nearest' });
    }, [nachrichten.length]);
    return (
        <div className="lesetext">
            <Head title={kopf.betreff} />
            <Link href="/nachrichten" className="textlink">
                {t('Alle Nachrichten')}
            </Link>
            <Kopf
                titel={kopf.betreff}
                unter={[kopf.mit, kopf.kind].filter(Boolean).join(', ')}
            />
            <div className="verlauf" role="log" aria-label={t('Verlauf')}>
                {nachrichten.map((n) => (
                    <div
                        key={n.id}
                        className={n.eigene ? 'blase eigene' : 'blase'}
                    >
                        <div className="small font-semibold">
                            {n.eigene ? t('Sie') : n.von}
                            <span className="ml-2 font-normal">
                                {zeitpunkt(n.am)}
                            </span>
                        </div>
                        {n.text}
                        {n.anhaenge.length ? (
                            <Anhangliste
                                adresse={`/nachrichten/${kopf.id}`}
                                anhaenge={n.anhaenge}
                            />
                        ) : null}
                    </div>
                ))}
            </div>
            {frage ? (
                <Antworten adresse={`/nachrichten/${kopf.id}`} frage={frage} />
            ) : null}
            {auswertung ? (
                <Auswertung
                    adresse={`/nachrichten/${kopf.id}`}
                    daten={auswertung}
                />
            ) : null}
            {gelesen ? (
                <p className="small muted mb-3">
                    {gelesen.von === 1
                        ? gelesen.gelesen
                            ? t('Gelesen')
                            : t('Noch nicht gelesen')
                        : t('Gelesen von :gelesen der :personen', {
                              gelesen: gelesen.gelesen,
                              personen: anzahl(
                                  gelesen.von,
                                  'Person',
                                  'Personen',
                              ),
                          })}
                </p>
            ) : null}
            {darfAntworten ? (
                <form
                    className="formular"
                    noValidate
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(`/nachrichten/${kopf.id}`, {
                            preserveScroll: true,
                            onSuccess: () => form.reset(),
                        });
                    }}
                >
                    <Textfeld
                        name={t('Antwort')}
                        wert={form.data.body}
                        aendern={(w) => form.setData('body', w)}
                        fehler={form.errors.body}
                        rows={3}
                        maxLength={5000}
                    />
                    {anhaenge ? (
                        <Dateiwahl
                            dateien={form.data.dateien}
                            aendern={(d) => form.setData('dateien', d)}
                            fehler={dateifehler(fehler)}
                        />
                    ) : null}
                    <Button
                        type="submit"
                        size="lg"
                        disabled={
                            form.processing || form.data.body.trim() === ''
                        }
                    >
                        {t('Senden')}
                    </Button>
                </form>
            ) : frage ? null : (
                <Alert>
                    {kopf.art === 'direct'
                        ? t(
                              'Diese Person liest hier nicht mehr mit. Bitte beginnen Sie eine neue Nachricht.',
                          )
                        : t(
                              'Auf diese Mitteilung kann nicht geantwortet werden.',
                          )}
                </Alert>
            )}
            <div ref={ende} />
        </div>
    );
}
