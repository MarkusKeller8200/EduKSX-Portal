import {
    AppFooter,
    AppHeader,
    Banner,
    BrandWordmark,
    buttonClasses,
    cn,
    Dock,
    EduksxIcon,
    SidebarLayout,
    SideNav,
    SideNavHeader,
    SideNavUser,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
    viewWidthClass,
} from '@eduksx/ui';
import { Link, router, usePage } from '@inertiajs/react';
import { type ReactNode, useEffect, useRef } from 'react';
import InertiaLinks from '@/components/inertia-links';
import Kopfwerkzeuge from '@/components/kopfwerkzeuge';
import { useMenue } from '@/components/navigation';
import type { Rolle } from '@/types/global';
import { seitensprache, t } from '@/lib/sprache';

const ROLLEN: Record<Rolle, string> = {
    guardian: 'Eltern',
    student: 'Lernende',
    teacher: 'Lehrperson',
    principal: 'Schulleitung',
    admin: 'Administration',
};

/** Seiten zum Lesen und für das Konto bleiben schmal, auch wenn «Breit» oder «Voll» gewählt ist (Guideline §4). */
const SCHMAL = /^(konto|info)\/|^(willkommen|fehler|nachweis)$/;

/** Rahmen aller Seiten aus @eduksx/ui: Kopf, Menü, Inhalt und Fuss mit den Pflichtlinks. */
export default function AppLayout({ children }: { children: ReactNode }) {
    const { component, props, url } = usePage();
    const { appVersion, auth, demo, errors, flash, links } = props;
    const menue = useMenue(auth.user?.role);
    const [ansicht, setAnsicht] = useViewWidth();
    const [ausrichtung] = useViewAlign();
    const leiste = auth.user !== null;
    const pfad = url.split(/[?#]/)[0];
    const inhalt = useRef<HTMLElement>(null);
    const erste = useRef(true);
    const breite = viewWidthClass(ansicht, SCHMAL.test(component));

    // Andere Sprache gewählt oder im Konto gespeichert: Texte neu laden
    useEffect(() => {
        if (props.sprache !== seitensprache()) {
            window.location.reload();
        }
    }, [props.sprache]);

    // Nach einem Wechsel der Seite steht der Fokus am Anfang des Inhalts (Tastatur, Bildschirmleser)
    useEffect(() => {
        if (!erste.current) {
            inhalt.current?.focus({ preventScroll: true });
        }
        erste.current = false;
    }, [pfad]);

    const werkzeuge = (
        <Kopfwerkzeuge
            seiten={[
                ...menue.seiten,
                { label: t('Hilfe'), href: '/hilfe' },
                { label: t('Sitemap'), href: '/sitemap' },
            ]}
            ansicht={ansicht}
            setAnsicht={setAnsicht}
            leiste={leiste}
        />
    );
    const seite = (
        <>
            {demo ? (
                <aside className="hinweis-band" aria-label={t('Demobetrieb')}>
                    <strong>{t('Demobetrieb')}</strong>{' '}
                    {t(
                        'mit erfundenen Daten. Bitte keine echten Namen eingeben.',
                    )}
                </aside>
            ) : null}
            {errors.sitzung || errors.absenz ? (
                <Banner variant="warning">
                    {errors.sitzung ?? errors.absenz}
                </Banner>
            ) : null}
            <main
                id="inhalt"
                tabIndex={-1}
                ref={inhalt}
                className={cn(
                    'w-full min-w-0 flex-1 p-4 sm:p-6 desk:p-8',
                    breite,
                    viewAlignClass(ausrichtung, leiste),
                )}
            >
                <div role="status">
                    {flash.status ? (
                        <Banner variant="success">{flash.status}</Banner>
                    ) : null}
                </div>
                <div className="pt-1">{children}</div>
            </main>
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
                    { label: t('Entwickler'), href: '/entwickler' },
                    { label: 'KI-Hinweise', href: '/ki-hinweise' },
                    { label: t('Impressum'), href: '/impressum' },
                    {
                        label: t('Projektseite'),
                        href: links.pages,
                        external: true,
                    },
                    {
                        label: t('Unterstützen'),
                        href: links.support,
                        external: true,
                    },
                    { label: t('Sitemap'), href: '/sitemap' },
                ].filter((l) => l.href)}
                sticky={false}
                widthClassName="max-w-none"
            />
        </>
    );
    const sprung = (
        <a href="#inhalt" className="sprunglink">
            {t('Zum Inhalt')}
        </a>
    );

    if (!auth.user) {
        return (
            <div className="flex min-h-dvh flex-col">
                {sprung}
                <AppHeader
                    product="Portal"
                    brand="education"
                    homeUrl="/"
                    currentModule="portal"
                >
                    {werkzeuge}
                    <Link
                        className={buttonClasses({ variant: 'outline' })}
                        href="/anmelden"
                    >
                        {t('Anmelden')}
                    </Link>
                </AppHeader>
                {seite}
            </div>
        );
    }

    return (
        <div className="mit-leiste">
            {sprung}
            <SidebarLayout
                sheetTitle={t('Menü')}
                header={
                    <InertiaLinks>
                        <SideNavHeader
                            brand={
                                <BrandWordmark
                                    brand="education"
                                    suffix="Portal"
                                />
                            }
                            mark={<EduksxIcon name="portal" size={28} />}
                            homeHref="/"
                        />
                    </InertiaLinks>
                }
                nav={
                    <InertiaLinks>
                        <SideNav
                            groups={menue.gruppen}
                            current={menue.aktiv}
                            variant="flaeche"
                            storageKey="portal"
                            label={t('Hauptmenü')}
                        />
                    </InertiaLinks>
                }
                footer={
                    <SideNavUser
                        name={auth.user.name}
                        detail={t(ROLLEN[auth.user.role])}
                        items={[
                            {
                                id: 'konto',
                                label: t('Konto'),
                                onSelect: () => router.visit('/konto'),
                            },
                            {
                                id: 'hilfe',
                                label: t('Hilfe'),
                                onSelect: () => router.visit('/hilfe'),
                            },
                            {
                                id: 'sitemap',
                                label: t('Sitemap'),
                                onSelect: () => router.visit('/sitemap'),
                            },
                            {
                                id: 'abmelden',
                                label: t('Abmelden'),
                                separatorBefore: true,
                                onSelect: () => router.post('/abmelden'),
                            },
                        ]}
                    />
                }
                topbar={
                    <header className="flex min-h-9 items-center justify-end gap-1 sm:gap-2">
                        <Link
                            href="/"
                            aria-label={t('EduKSX-Portal, Start')}
                            className="mr-auto desk:hidden"
                        >
                            <EduksxIcon name="portal" size={28} />
                        </Link>
                        {werkzeuge}
                    </header>
                }
            >
                <div className="flex min-h-[calc(100dvh-3.25rem)] flex-col">
                    {seite}
                </div>
            </SidebarLayout>
            <InertiaLinks>
                <Dock actions={menue.unten} label={t('Wichtigste Seiten')} />
            </InertiaLinks>
        </div>
    );
}
