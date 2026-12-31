import { gebiet, t } from '@/lib/sprache';

/** Datumsangaben und Zahlen in Schweizer Schreibweise. Reine Tage («2026-12-23») ohne Zeitzone lesen. */
function tag(wert: string): Date {
    return wert.length === 10 ? new Date(`${wert}T12:00:00`) : new Date(wert);
}

const kurz = {
    weekday: 'short',
    day: 'numeric',
    month: 'long',
} as const;
const mitJahr = {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
} as const;
const uhr = {
    hour: '2-digit',
    minute: '2-digit',
} as const;

const formatieren = (d: Date, form: Intl.DateTimeFormatOptions) => {
    // Kennt der Browser die Sprache nicht (oft Albanisch), stehen Zahlen statt fremder Monatsnamen
    const bekannt = Intl.DateTimeFormat.supportedLocalesOf(gebiet()).length > 0;
    return new Intl.DateTimeFormat(
        bekannt ? gebiet() : 'de-CH',
        bekannt || !form.month
            ? form
            : { day: 'numeric', month: 'numeric', year: form.year },
    ).format(d);
};

/** «Mi., 14. Oktober», ausserhalb des laufenden Jahres mit Jahr */
export function datum(wert: string): string {
    const d = tag(wert);
    return d.getFullYear() === new Date().getFullYear()
        ? formatieren(d, kurz)
        : formatieren(d, mitJahr);
}

export function zeitraum(von: string, bis: string): string {
    return von === bis
        ? datum(von)
        : t(':von bis :bis', { von: datum(von), bis: datum(bis) });
}

/** Heute nur die Uhrzeit, sonst Tag und Uhrzeit */
export function zeitpunkt(wert: string): string {
    const d = tag(wert);
    return d.toDateString() === new Date().toDateString()
        ? t('heute, :zeit', { zeit: formatieren(d, uhr) })
        : `${datum(wert)}, ${formatieren(d, uhr)}`;
}

/** «Mo., 18. Januar 2027»: Tag eines Termins, immer mit Wochentag */
export function termintag(wert: string): string {
    return formatieren(tag(wert), { weekday: 'short', ...mitJahr });
}

/** «16:20» */
export function uhrzeit(wert: string): string {
    return formatieren(tag(wert), uhr);
}

/** Wie weit weg ist die Frist? */
export function frist(wert: string): string {
    const tage = Math.round(
        (tag(wert).setHours(12, 0, 0, 0) - new Date().setHours(12, 0, 0, 0)) /
            86_400_000,
    );
    if (tage < 0) {
        return t('war fällig am :tag', { tag: datum(wert) });
    }
    if (tage < 2) {
        return tage === 0 ? t('heute') : t('morgen');
    }
    return t('bis :tag', { tag: datum(wert) });
}

export function anzahl(zahl: number, einzahl: string, mehrzahl: string) {
    return `${zahl} ${t(zahl === 1 ? einzahl : mehrzahl)}`;
}

export function note(wert: number): string {
    return wert.toLocaleString(gebiet(), {
        minimumFractionDigits: 1,
        maximumFractionDigits: 2,
    });
}

/** Gleichbleibende Farbe je Kind */
export function kindfarbe(id: string): string {
    let summe = 0;
    for (const zeichen of id) {
        summe = (summe * 31 + (zeichen.codePointAt(0) ?? 0)) % 997;
    }
    return `kindfarbe-${summe % 5}`;
}
