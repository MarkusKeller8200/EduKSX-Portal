import { Alert, Button } from '@eduksx/ui';
import { Head, Link, useForm, usePoll } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { Kopf } from '@/components/bausteine';
import { Textfeld } from '@/components/formular';
import { anzahl, zeitpunkt } from '@/lib/anzeige';

type Nachricht = {
    id: string;
    eigene: boolean;
    von: string;
    text: string;
    am: string;
};

export default function Unterhaltung({
    kopf,
    nachrichten,
    darfAntworten,
    gelesen,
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
}) {
    const form = useForm({ body: '' });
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
                Alle Nachrichten
            </Link>
            <Kopf
                titel={kopf.betreff}
                unter={[kopf.mit, kopf.kind].filter(Boolean).join(', ')}
            />
            <div className="verlauf" role="log" aria-label="Verlauf">
                {nachrichten.map((n) => (
                    <div
                        key={n.id}
                        className={n.eigene ? 'blase eigene' : 'blase'}
                    >
                        <div className="small font-semibold">
                            {n.eigene ? 'Sie' : n.von}
                            <span className="ml-2 font-normal">
                                {zeitpunkt(n.am)}
                            </span>
                        </div>
                        {n.text}
                    </div>
                ))}
            </div>
            {gelesen ? (
                <p className="small muted mb-3">
                    {gelesen.von === 1
                        ? gelesen.gelesen
                            ? 'Gelesen'
                            : 'Noch nicht gelesen'
                        : `Gelesen von ${gelesen.gelesen} der ${anzahl(gelesen.von, 'Person', 'Personen')}`}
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
                        name="Antwort"
                        wert={form.data.body}
                        aendern={(w) => form.setData('body', w)}
                        fehler={form.errors.body}
                        rows={3}
                        maxLength={5000}
                    />
                    <Button
                        type="submit"
                        size="lg"
                        disabled={
                            form.processing || form.data.body.trim() === ''
                        }
                    >
                        Senden
                    </Button>
                </form>
            ) : (
                <Alert>
                    {kopf.art === 'direct'
                        ? 'Diese Person liest hier nicht mehr mit. Bitte beginnen Sie eine neue Nachricht.'
                        : 'Auf diese Mitteilung kann nicht geantwortet werden.'}
                </Alert>
            )}
            <div ref={ende} />
        </div>
    );
}
