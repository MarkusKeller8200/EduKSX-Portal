import { Button } from '@eduksx/ui';
import { type PointerEvent, useEffect, useRef, useState } from 'react';
import { t } from '@/lib/sprache';

const TINTE = '#10233f';

/** Zeichenfeld für Finger, Stift und Maus. Liefert ein PNG als data:-Adresse, leer = null. */
export default function Unterschriftfeld({
    aendern,
}: {
    aendern: (bild: string | null) => void;
}) {
    const feld = useRef<HTMLCanvasElement>(null);
    const letzter = useRef<{ x: number; y: number } | null>(null);
    const strecke = useRef(0);
    const [leer, setLeer] = useState(true);

    // Auflösung des Bildschirms, höchstens doppelt: scharf und trotzdem klein
    useEffect(() => {
        const canvas = feld.current;
        if (!canvas) {
            return;
        }
        const dichte = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.min(canvas.clientWidth * dichte, 1400);
        canvas.height =
            (canvas.width * canvas.clientHeight) / canvas.clientWidth;
        const stift = canvas.getContext('2d');
        if (stift) {
            stift.strokeStyle = TINTE;
            stift.lineWidth = 2.4 * dichte;
            stift.lineCap = 'round';
            stift.lineJoin = 'round';
        }
    }, []);

    const punkt = (e: PointerEvent<HTMLCanvasElement>) => {
        const flaeche = e.currentTarget.getBoundingClientRect();
        const mass = e.currentTarget.width / flaeche.width;
        return {
            x: (e.clientX - flaeche.left) * mass,
            y: (e.clientY - flaeche.top) * mass,
        };
    };
    const zeichnen = (e: PointerEvent<HTMLCanvasElement>) => {
        const stift = e.currentTarget.getContext('2d');
        const von = letzter.current;
        if (!von || !stift) {
            return;
        }
        const nach = punkt(e);
        stift.beginPath();
        stift.moveTo(von.x, von.y);
        stift.lineTo(nach.x, nach.y);
        stift.stroke();
        strecke.current += Math.hypot(nach.x - von.x, nach.y - von.y);
        letzter.current = nach;
    };
    const absetzen = (e: PointerEvent<HTMLCanvasElement>) => {
        if (!letzter.current) {
            return;
        }
        letzter.current = null;
        // Ein versehentlicher Tupfer ist keine Unterschrift
        if (strecke.current > e.currentTarget.width / 8) {
            setLeer(false);
            aendern(e.currentTarget.toDataURL('image/png'));
        }
    };
    const loeschen = () => {
        const canvas = feld.current;
        canvas?.getContext('2d')?.clearRect(0, 0, canvas.width, canvas.height);
        strecke.current = 0;
        setLeer(true);
        aendern(null);
    };

    return (
        <div>
            <div className="unterschriftfeld">
                <canvas
                    ref={feld}
                    role="img"
                    aria-label={
                        leer
                            ? t('Feld zum Unterschreiben, noch leer')
                            : t('Feld zum Unterschreiben, unterschrieben')
                    }
                    onPointerDown={(e) => {
                        e.currentTarget.setPointerCapture(e.pointerId);
                        letzter.current = punkt(e);
                    }}
                    onPointerMove={zeichnen}
                    onPointerUp={absetzen}
                    onPointerCancel={absetzen}
                />
            </div>
            <Button
                variant="outline"
                className="mt-2"
                disabled={leer}
                onClick={loeschen}
            >
                {t('Nochmals')}
            </Button>
        </div>
    );
}
