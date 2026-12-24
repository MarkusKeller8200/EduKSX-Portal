import { Button } from '@eduksx/ui';
import { FileText, Paperclip, X } from '@eduksx/ui/lucide';
import { useId, useRef, useState } from 'react';
import { t } from '@/lib/sprache';

export type Anhang = {
    id: string;
    name: string;
    bild: boolean;
    groesse: number;
};

const HOECHSTENS = 3;
const KANTE = 2000;

export function groesse(bytes: number): string {
    return bytes < 1_000_000
        ? `${Math.max(1, Math.round(bytes / 1000))} KB`
        : `${(bytes / 1_000_000).toFixed(1)} MB`;
}

/** Die Prüfung meldet die Liste oder eine einzelne Datei («dateien.0») */
export function dateifehler(
    fehler: Record<string, string | undefined>,
): string | undefined {
    return Object.entries(fehler).find(([feld]) =>
        feld.startsWith('dateien'),
    )?.[1];
}

/** Fotos im Browser verkleinern: weniger Daten, und Ort und Gerät aus der Aufnahme bleiben auf dem Handy. */
async function verkleinern(datei: File): Promise<File> {
    if (!datei.type.startsWith('image/')) {
        return datei;
    }
    try {
        const bild = await createImageBitmap(datei);
        const mass = Math.min(1, KANTE / Math.max(bild.width, bild.height));
        const flaeche = document.createElement('canvas');
        flaeche.width = Math.round(bild.width * mass);
        flaeche.height = Math.round(bild.height * mass);
        const stift = flaeche.getContext('2d');
        if (!stift) {
            return datei;
        }
        // Durchsichtige Stellen würden im JPEG sonst schwarz
        stift.fillStyle = '#fff';
        stift.fillRect(0, 0, flaeche.width, flaeche.height);
        stift.drawImage(bild, 0, 0, flaeche.width, flaeche.height);
        bild.close();
        const klein = await new Promise<Blob | null>((fertig) =>
            flaeche.toBlob(fertig, 'image/jpeg', 0.85),
        );
        return klein
            ? new File([klein], datei.name.replace(/\.[^.]+$/, '') + '.jpg', {
                  type: 'image/jpeg',
              })
            : datei;
    } catch {
        // Unbekanntes Format: der Server prüft und erklärt es
        return datei;
    }
}

/** Dateien an eine Nachricht hängen */
export function Dateiwahl({
    dateien,
    aendern,
    fehler,
}: {
    dateien: File[];
    aendern: (dateien: File[]) => void;
    fehler?: string;
}) {
    const feld = useRef<HTMLInputElement>(null);
    const id = useId();
    const [laeuft, setLaeuft] = useState(false);
    const waehlen = async (neu: FileList | null) => {
        if (!neu?.length) {
            return;
        }
        setLaeuft(true);
        const fertig = await Promise.all([...neu].map(verkleinern));
        aendern([...dateien, ...fertig].slice(0, HOECHSTENS));
        setLaeuft(false);
        if (feld.current) {
            feld.current.value = '';
        }
    };
    return (
        <div>
            <input
                ref={feld}
                type="file"
                multiple
                hidden
                accept="application/pdf,image/jpeg,image/png"
                onChange={(e) => void waehlen(e.target.files)}
            />
            <Button
                variant="outline"
                aria-describedby={id}
                disabled={laeuft || dateien.length >= HOECHSTENS}
                onClick={() => feld.current?.click()}
            >
                <Paperclip aria-hidden="true" />
                {t('Datei anhängen')}
            </Button>
            <p id={id} className="small muted mt-1">
                {t(
                    'PDF, JPG oder PNG, höchstens 3 Dateien und zusammen 10 MB.',
                )}
            </p>
            {dateien.length ? (
                <ul className="mt-2 grid gap-1">
                    {dateien.map((d, i) => (
                        <li
                            key={`${d.name}-${i}`}
                            className="flex items-center gap-2"
                        >
                            <span className="min-w-0 wrap-anywhere">
                                {d.name}{' '}
                                <span className="small muted">
                                    {groesse(d.size)}
                                </span>
                            </span>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={t(':name entfernen', {
                                    name: d.name,
                                })}
                                onClick={() =>
                                    aendern(dateien.filter((_, j) => j !== i))
                                }
                            >
                                <X aria-hidden="true" />
                            </Button>
                        </li>
                    ))}
                </ul>
            ) : null}
            {fehler ? (
                <p className="fehlertext" role="alert">
                    {fehler}
                </p>
            ) : null}
        </div>
    );
}

/** Anhänge in einer Nachricht: Bilder als Vorschau, PDF als Link */
export function Anhangliste({
    adresse,
    anhaenge,
}: {
    adresse: string;
    anhaenge: Anhang[];
}) {
    return (
        <ul className="anhaenge">
            {anhaenge.map((a) => (
                <li key={a.id}>
                    <a
                        href={`${adresse}/anhaenge/${a.id}`}
                        target="_blank"
                        rel="noopener"
                    >
                        {a.bild ? (
                            <img
                                src={`${adresse}/anhaenge/${a.id}`}
                                alt={a.name}
                                loading="lazy"
                            />
                        ) : (
                            <>
                                <FileText aria-hidden="true" />
                                <span>{a.name}</span>
                                <span className="small">
                                    {groesse(a.groesse)}
                                </span>
                            </>
                        )}
                    </a>
                </li>
            ))}
        </ul>
    );
}
