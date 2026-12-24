import {
    type InputHTMLAttributes,
    type ReactNode,
    type TextareaHTMLAttributes,
    useId,
} from 'react';

type Eigenschaften = {
    id: string;
    'aria-invalid'?: true;
    'aria-describedby'?: string;
};

/** Beschriftetes Feld mit Hinweis und Fehlermeldung. Das Feld selbst bekommt die passenden Merkmale. */
export function Feld({
    name,
    fehler,
    hinweis,
    children,
}: {
    name: string;
    fehler?: string;
    hinweis?: ReactNode;
    children: (eigenschaften: Eigenschaften) => ReactNode;
}) {
    const id = useId();
    const beschreibung =
        [hinweis ? `${id}-hinweis` : '', fehler ? `${id}-fehler` : '']
            .filter(Boolean)
            .join(' ') || undefined;
    return (
        <div className="feld grid gap-1">
            <label htmlFor={id} className="font-medium">
                {name}
            </label>
            {children({
                id: id,
                'aria-invalid': fehler ? true : undefined,
                'aria-describedby': beschreibung,
            })}
            {hinweis ? (
                <span id={`${id}-hinweis`} className="small muted">
                    {hinweis}
                </span>
            ) : null}
            {fehler ? (
                <span id={`${id}-fehler`} className="fehlertext" role="alert">
                    {fehler}
                </span>
            ) : null}
        </div>
    );
}

/** Text, der nur einmal gezeigt wird (Schlüssel, Link), mit Taste zum Kopieren. */
export function Einmalig({
    titel,
    text,
    children,
}: {
    titel: string;
    text: string;
    children: ReactNode;
}) {
    return (
        <div className="meldung warnung" role="status">
            <strong>{titel}</strong>
            <p>{children}</p>
            <p>
                <code className="break-all">{text}</code>{' '}
                <button
                    type="button"
                    className="btn klein"
                    onClick={() => void navigator.clipboard?.writeText(text)}
                >
                    Kopieren
                </button>
            </p>
        </div>
    );
}

type Grund = {
    name: string;
    wert: string;
    aendern: (wert: string) => void;
    fehler?: string;
    hinweis?: ReactNode;
};

/** Einzeiliges Feld */
export function Eingabe({
    name,
    wert,
    aendern,
    fehler,
    hinweis,
    ...rest
}: Grund & Omit<InputHTMLAttributes<HTMLInputElement>, 'name' | 'value'>) {
    return (
        <Feld name={name} fehler={fehler} hinweis={hinweis}>
            {(m) => (
                <input
                    type="text"
                    {...rest}
                    {...m}
                    value={wert}
                    onChange={(e) => aendern(e.target.value)}
                />
            )}
        </Feld>
    );
}

/** Mehrzeiliges Feld */
export function Textfeld({
    name,
    wert,
    aendern,
    fehler,
    hinweis,
    ...rest
}: Grund & Omit<TextareaHTMLAttributes<HTMLTextAreaElement>, 'name'>) {
    return (
        <Feld name={name} fehler={fehler} hinweis={hinweis}>
            {(m) => (
                <textarea
                    rows={4}
                    {...rest}
                    {...m}
                    value={wert}
                    onChange={(e) => aendern(e.target.value)}
                />
            )}
        </Feld>
    );
}

/** Auswahl; «leer» ist der Text für «nichts gewählt» */
export function Auswahl({
    name,
    wert,
    aendern,
    fehler,
    hinweis,
    leer,
    optionen,
}: Grund & { leer?: string; optionen: [wert: string, text: string][] }) {
    return (
        <Feld name={name} fehler={fehler} hinweis={hinweis}>
            {(m) => (
                <select
                    {...m}
                    value={wert}
                    onChange={(e) => aendern(e.target.value)}
                >
                    {leer === undefined ? null : (
                        <option value="">{leer}</option>
                    )}
                    {optionen.map(([w, text]) => (
                        <option key={w} value={w}>
                            {text}
                        </option>
                    ))}
                </select>
            )}
        </Feld>
    );
}

export function Haken({
    name,
    an,
    aendern,
    gesperrt,
}: {
    name: ReactNode;
    an: boolean;
    aendern: (an: boolean) => void;
    gesperrt?: boolean;
}) {
    return (
        <label className="haken">
            <input
                type="checkbox"
                checked={an}
                disabled={gesperrt}
                onChange={(e) => aendern(e.target.checked)}
            />
            <span>{name}</span>
        </label>
    );
}

/** Mehrere Personen ankreuzen */
export function Mehrfachwahl({
    name,
    optionen,
    gewaehlt,
    aendern,
    fehler,
}: {
    name: string;
    optionen: { id: string; name: string; klasse?: string | null }[];
    gewaehlt: string[];
    aendern: (ids: string[]) => void;
    fehler?: string;
}) {
    return (
        <fieldset>
            <legend className="font-medium">{name}</legend>
            <div className="mehrfachwahl">
                {optionen.map((o) => (
                    <Haken
                        key={o.id}
                        name={o.klasse ? `${o.name}, ${o.klasse}` : o.name}
                        an={gewaehlt.includes(o.id)}
                        aendern={(an) =>
                            aendern(
                                an
                                    ? [...gewaehlt, o.id]
                                    : gewaehlt.filter((id) => id !== o.id),
                            )
                        }
                    />
                ))}
            </div>
            {fehler ? (
                <p className="fehlertext" role="alert">
                    {fehler}
                </p>
            ) : null}
        </fieldset>
    );
}
