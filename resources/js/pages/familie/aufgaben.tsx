import { router } from '@inertiajs/react';
import { Badge, Leer } from '@/components/bausteine';
import Kindseite from '@/components/kindseite';
import { frist } from '@/lib/anzeige';
import type { Aufgabe, Kind } from '@/types/global';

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
                        <label className="haken">
                            <input
                                type="checkbox"
                                checked={a.erledigt}
                                aria-label={`${a.titel} erledigt`}
                                onChange={(e) =>
                                    router.put(
                                        `/kinder/${kind.id}/aufgaben/${a.id}`,
                                        { erledigt: e.target.checked },
                                        { preserveScroll: true },
                                    )
                                }
                            />
                            erledigt
                        </label>
                    ) : a.erledigt ? (
                        <Badge cls="erfolg" sym="✓" text="erledigt" />
                    ) : (
                        <Badge cls="neutral" sym="○" text="offen" />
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
                <Leer>Keine anstehenden Aufgaben.</Leer>
            )}
            {vorbei.length ? (
                <details className="mt-4">
                    <summary className="mb-2 cursor-pointer font-medium">
                        {`Frühere Aufgaben (${vorbei.length})`}
                    </summary>
                    {liste(vorbei)}
                </details>
            ) : null}
        </Kindseite>
    );
}
