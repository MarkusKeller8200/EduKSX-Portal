export type Auth = {
    user: { id: string; name: string; email: string; role: Rolle } | null;
    can: { administration: boolean; erfassen: boolean };
};
export type Rolle = 'guardian' | 'student' | 'teacher' | 'principal' | 'admin';

export type AppVersion = {
    version: string;
    build: string | null;
    build_date: string | null;
    prototype: boolean;
    stufe: string;
    label: string;
};

export type Kind = {
    id: string;
    name: string;
    vorname: string;
    klasse: string | null;
    volljaehrig: boolean;
};

export type Absenz = {
    id: string;
    art: string;
    artText: string;
    von: string;
    bis: string;
    teil: string;
    bemerkung: string | null;
    status: string;
    statusText: string;
    antwort: string | null;
    gemeldetAm: string | null;
    gemeldetVon: string | null;
};

export type Aufgabe = {
    id: string;
    fach: string;
    titel: string;
    text: string | null;
    bis: string;
    erledigt: boolean;
    ueberfaellig: boolean;
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            auth: Auth;
            appVersion: AppVersion;
            links: {
                quellcode: string;
                repository: string;
                pages: string;
                support: string;
            };
            /** Sprache der Bedienung; leere Auswahl: nur Deutsch */
            sprache: string;
            sprachen: Record<string, string>;
            /** Demobetrieb mit erfundenen Daten */
            demo: boolean;
            offen: { nachrichten: number; mitteilungen: number };
            flash: { status: string | null };
        };
    }
}
