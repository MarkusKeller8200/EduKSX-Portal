import { Checkbox } from '@eduksx/ui';
import { router } from '@inertiajs/react';
import { Badge, Leer } from '@/components/bausteine';
import Kindseite from '@/components/kindseite';
import { frist } from '@/lib/anzeige';
import type { Aufgabe, Kind } from '@/types/global';
import { t } from '@/lib/sprache';

export default function Aufgaben({
    kind,
    geschwister,
    aufgaben,
    darfAbhaken,
}: {
    kind: Kind;
    geschwister: Kind[];
    aufgaben: Aufgabe[];
    darfAbhaken: boolean;
}) {
    const offen = aufgaben.filter((a) => !a.ueberfaellig);
    const vorbei = aufgaben.filter((a) => a.ueberfaellig).reverse();
    const liste = (teil: Aufgabe[]) => (
        <ul className="liste">
            {teil.map((a) => (
                <li key={a.id} className="eintrag">
                    <div className="text">
                        <div className="titel">{`${a.fach}: ${a.titel}`}</div>
                        {a.text ? (
                            <p className="wrap-anywhere whitespace-pre-line">
                                {a.text}
                            </p>
                        ) : null}
                        <p className="small muted">{frist(a.bis)}</p>
                    </div>
                    {darfAbhaken ? (
                        <Checkbox
                            className="haken"
                            checked={a.erledigt}
                            aria-label={t(':titel erledigt', {
                                titel: a.titel,
                            })}
                            onChange={(e) =>
                                router.put(
                                    `/kinder/${kind.id}/aufgaben/${a.id}`,
                                    { erledigt: e.target.checked },
                                    { preserveScroll: true },
                                )
                            }
                            label={t('erledigt')}
                        />
                    ) : a.erledigt ? (
                        <Badge cls="erfolg" sym="✓" text={t('erledigt')} />
                    ) : (
                        <Badge cls="neutral" sym="○" text={t('offen')} />
                    )}
                </li>
            ))}
        </ul>
    );
    return (
        <Kindseite kind={kind} geschwister={geschwister} bereich="aufgaben">
            {offen.length ? (
                liste(offen)
            ) : (
                <Leer>{t('Keine anstehenden Aufgaben.')}</Leer>
            )}
            {vorbei.length ? (
                <details className="mt-4">
                    <summary className="mb-2 cursor-pointer font-medium">
                        {t('Frühere Aufgaben (:anzahl)', {
                            anzahl: vorbei.length,
                        })}
                    </summary>
                    {liste(vorbei)}
                </details>
            ) : null}
        </Kindseite>
    );
}
