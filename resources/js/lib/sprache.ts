import { setUiLanguage } from '@eduksx/ui/experimental';

/**
 * Bedienung in weiteren Sprachen (KONZEPT-PORTAL §9). Schlüssel ist der deutsche Text; fehlt eine Übersetzung, steht er
 * auf Deutsch da. Dieselben Dateien braucht der Server (`lang/<code>.json`), Platzhalter schreibt man wie dort: `:name`.
 */
const dateien = import.meta.glob<Record<string, string>>(
    ['/lang/*.json', '!/lang/de.json'],
    {
        import: 'default',
    },
);

const GEBIET: Record<string, string> = {
    en: 'en-GB',
    sq: 'sq',
    pt: 'pt-PT',
    it: 'it-CH',
    tr: 'tr-TR',
    sr: 'sr-Latn-RS',
    es: 'es-ES',
};

let texte: Record<string, string> = {};

/** Die Sprache steht auf dem Element `html`; Deutsch braucht keine Datei. */
export const seitensprache = () =>
    document.documentElement.lang.split('-')[0] || 'de';

/** Sprache für Datum und Zahlen */
export const gebiet = () => GEBIET[seitensprache()] ?? 'de-CH';

/**
 * Vor dem ersten Zeichnen laden. Die Bausteine von @eduksx/ui übersetzen ebenfalls nach dem deutschen Text: Sie erhalten
 * die Texte des Portals, auf Englisch zusätzlich den mitgelieferten Katalog.
 */
export async function spracheLaden(): Promise<void> {
    texte =
        (await dateien[`/lang/${seitensprache()}.json`]?.().catch(
            () => undefined,
        )) ?? {};
    const code = seitensprache();
    if (code === 'de') {
        return;
    }
    const mitgeliefert =
        code === 'en'
            ? await import('@eduksx/ui/languages/en').then(
                  (m) => m.en.texts,
                  () => ({}),
              )
            : {};
    setUiLanguage({ code, texts: { ...mitgeliefert, ...texte } });
}

export function t(
    text: string,
    werte: Record<string, string | number | null | undefined> = {},
): string {
    const uebersetzt = texte[text] ?? text;
    return uebersetzt.replace(/:([a-z_]+)/g, (ganz, name: string) =>
        name in werte ? String(werte[name] ?? '') : ganz,
    );
}
