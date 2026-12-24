/** Datumsangaben und Zahlen in Schweizer Schreibweise. Reine Tage («2026-12-23») ohne Zeitzone lesen. */
function tag(wert: string): Date {
    return wert.length === 10 ? new Date(`${wert}T12:00:00`) : new Date(wert);
}

const kurz = new Intl.DateTimeFormat('de-CH', {
    weekday: 'short',
    day: 'numeric',
    month: 'long',
});
const mitJahr = new Intl.DateTimeFormat('de-CH', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});
const uhr = new Intl.DateTimeFormat('de-CH', {
    hour: '2-digit',
    minute: '2-digit',
});

/** «Mi., 14. Oktober», ausserhalb des laufenden Jahres mit Jahr */
export function datum(wert: string): string {
    const d = tag(wert);
    return d.getFullYear() === new Date().getFullYear()
        ? kurz.format(d)
        : mitJahr.format(d);
}

export function zeitraum(von: string, bis: string): string {
    return von === bis ? datum(von) : `${datum(von)} bis ${datum(bis)}`;
}

/** Heute nur die Uhrzeit, sonst Tag und Uhrzeit */
export function zeitpunkt(wert: string): string {
    const d = tag(wert);
    return d.toDateString() === new Date().toDateString()
        ? `heute, ${uhr.format(d)}`
        : `${datum(wert)}, ${uhr.format(d)}`;
}

/** Wie weit weg ist die Frist? */
export function frist(wert: string): string {
    const tage = Math.round(
        (tag(wert).setHours(12, 0, 0, 0) - new Date().setHours(12, 0, 0, 0)) /
            86_400_000,
    );
    if (tage < 0) {
        return `war fällig am ${datum(wert)}`;
    }
    if (tage < 2) {
        return tage === 0 ? 'heute' : 'morgen';
    }
    return `bis ${datum(wert)}`;
}

export function anzahl(zahl: number, einzahl: string, mehrzahl: string) {
    return `${zahl} ${zahl === 1 ? einzahl : mehrzahl}`;
}

export function note(wert: number): string {
    return wert.toLocaleString('de-CH', {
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
