import {
    AppFooter,
    AppHeader,
    Banner,
    ColorSchemeToggle,
    useColorScheme,
} from '@eduksx/ui';
import { Link, usePage } from '@inertiajs/react';
import { type ReactNode, useEffect, useRef } from 'react';
import Navigation from '@/components/navigation';

/** Rahmen aller Seiten: Kopf, Hauptmenü, Inhalt und Fuss mit den Pflichtlinks. */
export default function AppLayout({ children }: { children: ReactNode }) {
    const { props, url } = usePage();
    const { appVersion, auth, demo, errors, flash, links } = props;
    const [schema, setSchema] = useColorScheme();
    const pfad = url.split(/[?#]/)[0];
    const inhalt = useRef<HTMLElement>(null);
    const erste = useRef(true);

    // Nach einem Wechsel der Seite steht der Fokus am Anfang des Inhalts (Tastatur, Bildschirmleser)
    useEffect(() => {
        if (!erste.current) {
            inhalt.current?.focus({ preventScroll: true });
        }
        erste.current = false;
    }, [pfad]);

    return (
        <div
            className={`flex min-h-dvh flex-col ${auth.user ? 'mit-leiste' : ''}`}
        >
            <a href="#inhalt" className="sprunglink">
                Zum Inhalt
            </a>
            <AppHeader
                product="Portal"
                brand="education"
                homeUrl="/"
                currentModule="portal"
            >
                {auth.user ? null : (
                    <Link className="btn klein" href="/anmelden">
                        Anmelden
                    </Link>
                )}
                <ColorSchemeToggle
                    value={schema}
                    onChange={setSchema}
                    label="Farbschema"
                />
            </AppHeader>
            {demo ? (
                <aside className="hinweis-band" aria-label="Demobetrieb">
                    <strong>Demobetrieb</strong> mit erfundenen Daten. Bitte
                    keine echten Namen eingeben.
                </aside>
            ) : null}
            {errors.sitzung || errors.absenz ? (
                <Banner variant="warning">
                    {errors.sitzung ?? errors.absenz}
                </Banner>
            ) : null}
            <div className={auth.user ? 'rahmen' : 'rahmen ohne-leiste'}>
                {auth.user ? <Navigation rolle={auth.user.role} /> : null}
                <main
                    id="inhalt"
                    tabIndex={-1}
                    ref={inhalt}
                    className="min-w-0"
                >
                    <div role="status">
                        {flash.status ? (
                            <Banner variant="success">{flash.status}</Banner>
                        ) : null}
                    </div>
                    <div className="inhalt">{children}</div>
                </main>
            </div>
            <AppFooter
                version={appVersion.version}
                stage={appVersion.stufe}
                build={appVersion.build ?? undefined}
                versionHref="/versionen"
                helpHref="/hilfe"
                privacyHref="/datenschutz"
                legalHref="/rechtliches"
                sourceUrl={links.quellcode}
                issuesUrl={`${links.repository}/issues/new/choose`}
                links={[
                    { label: 'API', href: '/api/docs' },
                    { label: 'Entwickler', href: '/entwickler' },
                    { label: 'KI-Hinweise', href: '/ki-hinweise' },
                    { label: 'Impressum', href: '/impressum' },
                    {
                        label: 'Projektseite',
                        href: links.pages,
                        external: true,
                    },
                    {
                        label: 'Unterstützen',
                        href: links.support,
                        external: true,
                    },
                    { label: 'Sitemap', href: '/sitemap' },
                ].filter((l) => l.href)}
                sticky={false}
                widthClassName="max-w-none"
            />
        </div>
    );
}
