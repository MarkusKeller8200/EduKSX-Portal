import { buttonClasses } from '@eduksx/ui';
import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Kindmarke } from '@/components/bausteine';
import type { Kind } from '@/types/global';
import { t } from '@/lib/sprache';

const BEREICHE = [
    ['absenzen', 'Absenzen'],
    ['resultate', 'Noten'],
    ['journal', 'Journal'],
    ['aufgaben', 'Aufgaben'],
] as const;

/** Kopf der Seiten zu einem Kind: Name, Wechsel zu Geschwistern, Bereiche. */
export default function Kindseite({
    kind,
    geschwister,
    bereich,
    children,
}: {
    kind: Kind;
    geschwister: Kind[];
    bereich: (typeof BEREICHE)[number][0];
    children: ReactNode;
}) {
    const { auth } = usePage().props;
    const andere = geschwister.filter((g) => g.id !== kind.id);
    const titel = t(BEREICHE.find(([b]) => b === bereich)?.[1] ?? '');
    return (
        <>
            <Head title={`${titel}: ${kind.vorname}`} />
            <div className="seitenkopf">
                <div className="flex items-center gap-3">
                    <Kindmarke id={kind.id} name={kind.vorname} />
                    <div>
                        <h1>
                            {auth.user?.role === 'student'
                                ? titel
                                : t(':titel von :vorname', {
                                      titel: titel,
                                      vorname: kind.vorname,
                                  })}
                        </h1>
                        <p className="muted">
                            {[kind.name, kind.klasse]
                                .filter(Boolean)
                                .join(', ')}
                        </p>
                    </div>
                </div>
                {andere.length ? (
                    <nav className="aktionen" aria-label={t('Anderes Kind')}>
                        {andere.map((g) => (
                            <Link
                                key={g.id}
                                href={`/kinder/${g.id}/${bereich}`}
                                className={buttonClasses({
                                    variant: 'outline',
                                })}
                            >
                                {t('Zu :vorname', { vorname: g.vorname })}
                            </Link>
                        ))}
                    </nav>
                ) : null}
            </div>
            <nav className="reiter" aria-label={t('Bereiche')}>
                {BEREICHE.map(([adresse, name]) => (
                    <Link
                        key={adresse}
                        href={`/kinder/${kind.id}/${adresse}`}
                        className="reiterlink"
                        aria-current={adresse === bereich ? 'page' : undefined}
                    >
                        {t(name)}
                    </Link>
                ))}
            </nav>
            {children}
        </>
    );
}
