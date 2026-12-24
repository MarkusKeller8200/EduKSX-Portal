import {
    Alert,
    Button,
    Checkbox,
    Field,
    Input,
    NativeSelect,
    RadioGroup,
    Textarea,
} from '@eduksx/ui';
import {
    type InputHTMLAttributes,
    type ReactNode,
    type TextareaHTMLAttributes,
} from 'react';

/** Kennung und Verweise setzt `Field` aus @eduksx/ui selbst. */
type Eigenschaften = Record<string, never>;

/** Beschriftetes Feld mit Hinweis und Fehlermeldung */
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
    return (
        <Field label={name} hint={hinweis} error={fehler} className="feld">
            {children({})}
        </Field>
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
        <Alert variant="warning" title={titel} announce>
            <p>{children}</p>
            <p>
                <code className="break-all">{text}</code>{' '}
                <Button
                    variant="outline"
                    onClick={() => void navigator.clipboard?.writeText(text)}
                >
                    Kopieren
                </Button>
            </p>
        </Alert>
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
                <Input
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
                <Textarea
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
                <NativeSelect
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
                </NativeSelect>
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
        <Checkbox
            className="haken"
            label={name}
            checked={an}
            disabled={gesperrt}
            onChange={(e) => aendern(e.target.checked)}
        />
    );
}

/** Eine Möglichkeit aus wenigen wählen */
export function Wahl({
    name,
    wert,
    aendern,
    optionen,
    fehler,
}: {
    name: string;
    wert: string;
    aendern: (wert: string) => void;
    optionen: [wert: string, text: string][];
    fehler?: string;
}) {
    return (
        <RadioGroup
            className="wahl"
            legend={name}
            value={wert}
            onChange={aendern}
            options={optionen.map(([value, label]) => ({ value, label }))}
            error={fehler}
        />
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
