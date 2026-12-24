import {
    APPEARANCE_COMMAND,
    AppearanceButton,
    ColorSchemeToggle,
    type CommandItem,
    CommandPaletteButton,
    ContrastToggle,
    FullscreenButton,
    useColorScheme,
    useContrast,
    ViewAlignToggle,
    type ViewWidth,
    ViewWidthToggle,
} from '@eduksx/ui';
import { router } from '@inertiajs/react';
import { t } from '@/lib/sprache';

/**
 * Werkzeuge der Kopfzeile in der Reihenfolge der UI-Guideline §4: Suche, Ansicht, Farbschema, Kontrast, Erscheinungsbild.
 * Die Suche findet nur Seiten aus dem eigenen Menü, keine Personen und keine Inhalte. Alle Wahlen bleiben im Browser.
 */
export default function Kopfwerkzeuge({
    seiten,
    ansicht,
    setAnsicht,
    leiste,
}: {
    seiten: { label: string; href: string }[];
    ansicht: ViewWidth;
    setAnsicht: (ansicht: ViewWidth) => void;
    /** Navigation links vorhanden */
    leiste: boolean;
}) {
    const [schema, setSchema] = useColorScheme();
    const [kontrast, setKontrast] = useContrast();
    const treffer: CommandItem[] = [
        ...seiten.map((s, i) => ({
            id: s.href,
            group: t('Seiten'),
            label: s.label,
            suggested: i < 6,
            onSelect: () => router.visit(s.href),
        })),
        {
            id: 'kontrast',
            group: t('Einstellungen'),
            label: kontrast ? t('Kontrast normal') : t('Kontrast erhöhen'),
            onSelect: () => setKontrast(!kontrast),
        },
        APPEARANCE_COMMAND,
    ];
    return (
        <>
            <CommandPaletteButton items={treffer} />
            <div className="hidden items-center gap-2 desk:flex">
                <ViewWidthToggle value={ansicht} onChange={setAnsicht} />
                <ViewAlignToggle sideNav={leiste} />
                <FullscreenButton />
            </div>
            <ColorSchemeToggle
                value={schema}
                onChange={setSchema}
                label={t('Farbschema')}
            />
            <ContrastToggle value={kontrast} onChange={setKontrast} />
            <AppearanceButton />
        </>
    );
}
