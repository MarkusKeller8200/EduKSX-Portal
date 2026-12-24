import { Button, Card, Input, NativeSelect, Textarea } from '@eduksx/ui';
import { router, useForm } from '@inertiajs/react';
import { Leer, Stand } from '@/components/bausteine';
import { Feld, Wahl } from '@/components/formular';
import Kindseite from '@/components/kindseite';
import { zeitpunkt, zeitraum } from '@/lib/anzeige';
import type { Absenz, Kind } from '@/types/global';
import { t } from '@/lib/sprache';

type Jokertage = { erlaubt: number; bezogen: number; schuljahr: string };

const HINWEIS: Record<string, string> = {
    illness: 'Bitte vor Unterrichtsbeginn melden.',
    appointment: 'Wenn möglich ausserhalb der Unterrichtszeit.',
    free_day: 'Ohne Begründung, bitte je Tag eine Meldung.',
    leave_request: 'Die Schule entscheidet und antwortet hier.',
};

export default function Absenzen({
    kind,
    geschwister,
    absenzen,
    darfMelden,
    jokertage,
    arten,
    teile,
    heute,
}: {
    kind: Kind;
    geschwister: Kind[];
    absenzen: Absenz[];
    darfMelden: boolean;
    jokertage: Jokertage;
    arten: Record<string, string>;
    teile: Record<string, string>;
    heute: string;
}) {
    return (
        <Kindseite kind={kind} geschwister={geschwister} bereich="absenzen">
            {darfMelden ? (
                <Melden
                    kind={kind}
                    arten={arten}
                    teile={teile}
                    heute={heute}
                    jokertage={jokertage}
                />
            ) : null}
            <h2 className="mt-6 mb-2">{t('Gemeldet')}</h2>
            {absenzen.length ? (
                <ul className="liste">
                    {absenzen.map((a) => (
                        <li key={a.id} className="eintrag flex-wrap">
                            <div className="text">
                                <div className="titel">
                                    {`${a.artText}, ${zeitraum(a.von, a.bis)}`}
                                    {a.von === a.bis ? (
                                        <span className="font-normal">{` (${a.teil})`}</span>
                                    ) : null}
                                </div>
                                {a.bemerkung ? <p>{a.bemerkung}</p> : null}
                                {a.antwort ? (
                                    <p>
                                        <strong>{t('Schule:')}</strong>{' '}
                                        {a.antwort}
                                    </p>
                                ) : null}
                                <p className="small muted">
                                    {[
                                        a.gemeldetAm
                                            ? t('gemeldet :gemeldetam', {
                                                  gemeldetam: zeitpunkt(
                                                      a.gemeldetAm,
                                                  ),
                                              })
                                            : '',
                                        a.gemeldetVon
                                            ? t('von :gemeldetvon', {
                                                  gemeldetvon: a.gemeldetVon,
                                              })
                                            : '',
                                    ]
                                        .filter(Boolean)
                                        .join(' ')}
                                </p>
                            </div>
                            <Stand status={a.status} text={a.statusText} />
                            {darfMelden && a.status === 'reported' ? (
                                <Button
                                    variant="outline"
                                    aria-label={t(
                                        ':arttext, :bis zurückziehen',
                                        {
                                            arttext: a.artText,
                                            bis: zeitraum(a.von, a.bis),
                                        },
                                    )}
                                    onClick={() =>
                                        router.delete(
                                            `/kinder/${kind.id}/absenzen/${a.id}`,
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {t('Zurückziehen')}
                                </Button>
                            ) : null}
                        </li>
                    ))}
                </ul>
            ) : (
                <Leer>{t('Noch keine Absenzen gemeldet.')}</Leer>
            )}
        </Kindseite>
    );
}

function Melden({
    kind,
    arten,
    teile,
    heute,
    jokertage,
}: {
    kind: Kind;
    arten: Record<string, string>;
    teile: Record<string, string>;
    heute: string;
    jokertage: Jokertage;
}) {
    const form = useForm({
        kind: 'illness',
        starts_on: heute,
        ends_on: heute,
        day_part: 'full_day',
        note: '',
    });
    const einTag = form.data.starts_on === form.data.ends_on;
    const joker = form.data.kind === 'free_day';
    const rest = Math.max(0, jokertage.erlaubt - jokertage.bezogen);
    return (
        <Card className="mb-4 px-5" id="melden">
            <h2>{t('Absenz melden')}</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(`/kinder/${kind.id}/absenzen`, {
                        preserveScroll: true,
                        onSuccess: () => form.reset(),
                    });
                }}
            >
                <Wahl
                    name={t('Grund')}
                    wert={form.data.kind}
                    aendern={(kind_) =>
                        form.setData({
                            ...form.data,
                            kind: kind_,
                            ends_on:
                                kind_ === 'free_day'
                                    ? form.data.starts_on
                                    : form.data.ends_on,
                        })
                    }
                    optionen={Object.entries(arten)}
                    fehler={form.errors.kind}
                />
                <p className="small muted" aria-live="polite">
                    {t(HINWEIS[form.data.kind] ?? '')}
                    {joker
                        ? t(
                              ' Im Schuljahr :schuljahr noch :rest von :erlaubt.',
                              {
                                  schuljahr: jokertage.schuljahr,
                                  rest: rest,
                                  erlaubt: jokertage.erlaubt,
                              },
                          )
                        : ''}
                </p>
                <div className="zeile">
                    <Feld
                        name={joker ? t('Tag') : t('Von')}
                        fehler={form.errors.starts_on}
                    >
                        {(m) => (
                            <Input
                                {...m}
                                type="date"
                                required
                                value={form.data.starts_on}
                                onChange={(e) => {
                                    const von = e.target.value;
                                    form.setData({
                                        ...form.data,
                                        starts_on: von,
                                        ends_on:
                                            joker || form.data.ends_on < von
                                                ? von
                                                : form.data.ends_on,
                                    });
                                }}
                            />
                        )}
                    </Feld>
                    {joker ? null : (
                        <Feld name={t('Bis')} fehler={form.errors.ends_on}>
                            {(m) => (
                                <Input
                                    {...m}
                                    type="date"
                                    required
                                    min={form.data.starts_on}
                                    value={form.data.ends_on}
                                    onChange={(e) =>
                                        form.setData('ends_on', e.target.value)
                                    }
                                />
                            )}
                        </Feld>
                    )}
                    {einTag ? (
                        <Feld name={t('Umfang')} fehler={form.errors.day_part}>
                            {(m) => (
                                <NativeSelect
                                    {...m}
                                    value={form.data.day_part}
                                    onChange={(e) =>
                                        form.setData('day_part', e.target.value)
                                    }
                                >
                                    {Object.entries(teile).map(
                                        ([wert, text]) => (
                                            <option key={wert} value={wert}>
                                                {text}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            )}
                        </Feld>
                    ) : null}
                </div>
                {joker ? null : (
                    <Feld
                        name={
                            form.data.kind === 'leave_request'
                                ? t('Begründung')
                                : t('Bemerkung (freiwillig)')
                        }
                        fehler={form.errors.note}
                        hinweis={t(
                            'Nur für die Lehrpersonen Ihres Kindes. Eine Diagnose braucht es nicht.',
                        )}
                    >
                        {(m) => (
                            <Textarea
                                {...m}
                                rows={3}
                                maxLength={1000}
                                value={form.data.note}
                                onChange={(e) =>
                                    form.setData('note', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                )}
                <Button
                    type="submit"
                    size="lg"
                    disabled={form.processing || (joker && rest === 0)}
                >
                    {form.data.kind === 'leave_request'
                        ? t('Gesuch einreichen')
                        : t('Melden')}
                </Button>
            </form>
        </Card>
    );
}
