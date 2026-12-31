import { Card } from '@eduksx/ui';
import { usePage } from '@inertiajs/react';
import { Badge, Leer } from '@/components/bausteine';
import Gesehen from '@/components/gesehen';
import Kindseite from '@/components/kindseite';
import { datum } from '@/lib/anzeige';
import type { Kind } from '@/types/global';
import { t } from '@/lib/sprache';

export type Eintrag = {
    id: string;
    art: string;
    artText: string;
    titel: string;
    text: string;
    am: string;
    von: string;
    fuerKind: boolean;
    gesehen: boolean;
    gesehenVon: string[];
};

export default function Journal({
    kind,
    geschwister,
    eintraege,
    darfBestaetigen,
}: {
    kind: Kind;
    geschwister: Kind[];
    eintraege: Eintrag[];
    darfBestaetigen: boolean;
}) {
    const { auth } = usePage().props;
    return (
        <Kindseite kind={kind} geschwister={geschwister} bereich="journal">
            {eintraege.length ? (
                eintraege.map((e) => (
                    <Card key={e.id} className="mb-4 px-5">
                        <h2 className="flex flex-wrap items-center gap-2">
                            {e.titel}
                            <Badge
                                cls={
                                    e.art === 'praise'
                                        ? 'erfolg'
                                        : e.art === 'incident'
                                          ? 'warnung'
                                          : 'neutral'
                                }
                                sym={
                                    e.art === 'praise'
                                        ? '★'
                                        : e.art === 'incident'
                                          ? '!'
                                          : '•'
                                }
                                text={e.artText}
                            />
                        </h2>
                        <p className="small muted">{`${datum(e.am)}, ${e.von}`}</p>
                        <p className="my-3 wrap-anywhere whitespace-pre-line">
                            {e.text}
                        </p>
                        {auth.user?.role === 'student' ? null : (
                            <p className="small muted mb-2">
                                {e.fuerKind
                                    ? t('Auch für :vorname sichtbar', {
                                          vorname: kind.vorname,
                                      })
                                    : t('Für :vorname nicht sichtbar', {
                                          vorname: kind.vorname,
                                      })}
                            </p>
                        )}
                        <Gesehen
                            adresse={`/kinder/${kind.id}/journal/${e.id}`}
                            titel={e.titel}
                            gesehen={e.gesehen}
                            gesehenVon={e.gesehenVon}
                            darf={darfBestaetigen}
                        />
                    </Card>
                ))
            ) : (
                <Leer>{t('Noch keine Einträge im Journal.')}</Leer>
            )}
        </Kindseite>
    );
}
