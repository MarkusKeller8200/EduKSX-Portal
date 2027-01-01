import { Button, Checkbox, Input } from '@eduksx/ui';
import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Dateiwahl, dateifehler } from '@/components/anhaenge';
import { Kopf, Leer } from '@/components/bausteine';
import { Auswahl, Eingabe, Textfeld, Wahl } from '@/components/formular';
import FrageErfassen, { KEINE_FRAGE } from '@/components/frage-erfassen';
import { t } from '@/lib/sprache';

type Kontakt = {
    key: string;
    name: string;
    rolle: string;
    kind: string | null;
    klasse: string | null;
};

export default function Neu({
    kontakte,
    klassen,
    an,
    anhaenge,
}: {
    kontakte: Kontakt[];
    klassen: { id: string; name: string }[];
    an: string | null;
    /** Dateien anhängen ist eingeschaltet */
    anhaenge: boolean;
}) {
    const [anKlasse, setAnKlasse] = useState(false);
    const [suche, setSuche] = useState('');
    const form = useForm({
        an: kontakte.some((k) => k.key === an) && an ? [an] : ([] as string[]),
        klasse: '',
        gruppe: 'guardians',
        betreff: '',
        body: '',
        dateien: [] as File[],
        ...KEINE_FRAGE,
    });
    const fehler = form.errors as Record<string, string | undefined>;
    const sichtbar = kontakte.filter((k) =>
        [k.name, k.kind, k.klasse]
            .join(' ')
            .toLowerCase()
            .includes(suche.trim().toLowerCase()),
    );
    return (
        <div className="lesetext">
            <Head title={t('Neue Nachricht')} />
            <Kopf titel={t('Neue Nachricht')} />
            {kontakte.length === 0 && klassen.length === 0 ? (
                <Leer>
                    {t('Zurzeit gibt es niemanden, dem Sie schreiben können.')}
                </Leer>
            ) : (
                <form
                    className="formular"
                    noValidate
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform(
                            ({
                                an: personen,
                                klasse,
                                gruppe,
                                frage,
                                frage_bis,
                                antworten,
                                termine,
                                ...rest
                            }) =>
                                anKlasse
                                    ? {
                                          ...rest,
                                          klasse,
                                          gruppe,
                                          frage,
                                          frage_bis,
                                          ...(frage === 'choice'
                                              ? { antworten }
                                              : {}),
                                          ...(frage === 'appointment'
                                              ? { termine }
                                              : {}),
                                      }
                                    : { ...rest, an: personen },
                        );
                        form.post('/nachrichten');
                    }}
                >
                    {klassen.length ? (
                        <Wahl
                            name={t('An')}
                            wert={anKlasse ? 'klasse' : 'personen'}
                            aendern={(w) => setAnKlasse(w === 'klasse')}
                            optionen={[
                                ['personen', t('einzelne Personen')],
                                ['klasse', t('eine ganze Klasse')],
                            ]}
                        />
                    ) : null}
                    {anKlasse ? (
                        <>
                            <div className="zeile">
                                <Auswahl
                                    name={t('Klasse')}
                                    wert={form.data.klasse}
                                    aendern={(w) => form.setData('klasse', w)}
                                    fehler={fehler.klasse}
                                    leer={t('bitte wählen')}
                                    optionen={klassen.map((k) => [
                                        k.id,
                                        k.name,
                                    ])}
                                />
                                <Auswahl
                                    name={t('Gruppe')}
                                    wert={form.data.gruppe}
                                    aendern={(w) => form.setData('gruppe', w)}
                                    fehler={fehler.gruppe}
                                    optionen={[
                                        ['guardians', t('Eltern')],
                                        ['students', t('Lernende')],
                                        ['all', t('Eltern und Lernende')],
                                    ]}
                                />
                            </div>
                            <p className="small muted">
                                {t(
                                    'Antworten gehen nur an Sie. Die Empfänger:innen sehen einander nicht.',
                                )}
                            </p>
                        </>
                    ) : (
                        <fieldset>
                            <legend className="font-medium">
                                {t('Empfänger:innen')}
                            </legend>
                            {kontakte.length > 8 ? (
                                <div className="eingabe my-2">
                                    <Input
                                        type="search"
                                        aria-label={t('Personen filtern')}
                                        placeholder={t(
                                            'Name, Kind oder Klasse',
                                        )}
                                        value={suche}
                                        onChange={(e) =>
                                            setSuche(e.target.value)
                                        }
                                    />
                                </div>
                            ) : null}
                            <div className="mehrfachwahl">
                                {sichtbar.map((k) => (
                                    <Checkbox
                                        key={k.key}
                                        className="haken"
                                        checked={form.data.an.includes(k.key)}
                                        onChange={(e) =>
                                            form.setData(
                                                'an',
                                                e.target.checked
                                                    ? [...form.data.an, k.key]
                                                    : form.data.an.filter(
                                                          (x) => x !== k.key,
                                                      ),
                                            )
                                        }
                                        label={
                                            <>
                                                <span className="py-1">
                                                    {k.name}
                                                    <span className="small muted block">
                                                        {[
                                                            k.rolle,
                                                            k.kind,
                                                            k.klasse,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(', ')}
                                                    </span>
                                                </span>
                                            </>
                                        }
                                    />
                                ))}
                            </div>
                            {fehler.an ? (
                                <p className="fehlertext" role="alert">
                                    {fehler.an}
                                </p>
                            ) : null}
                        </fieldset>
                    )}
                    <Eingabe
                        name={t('Betreff')}
                        wert={form.data.betreff}
                        aendern={(w) => form.setData('betreff', w)}
                        fehler={fehler.betreff}
                        maxLength={120}
                    />
                    <Textfeld
                        name={t('Nachricht')}
                        wert={form.data.body}
                        aendern={(w) => form.setData('body', w)}
                        fehler={fehler.body}
                        rows={7}
                        maxLength={5000}
                    />
                    {anhaenge ? (
                        <Dateiwahl
                            dateien={form.data.dateien}
                            aendern={(d) => form.setData('dateien', d)}
                            fehler={dateifehler(fehler)}
                        />
                    ) : null}
                    {anKlasse ? (
                        <FrageErfassen
                            daten={form.data}
                            aendern={(neu) =>
                                form.setData((d) => ({ ...d, ...neu }))
                            }
                            fehler={fehler}
                        />
                    ) : null}
                    <Button type="submit" size="lg" disabled={form.processing}>
                        {t('Senden')}
                    </Button>
                </form>
            )}
        </div>
    );
}
