import { Alert } from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import Titel from '@/components/titel';

type Angaben = {
    operator: string;
    address: string;
    email: string;
    privacy_email: string;
};

/** Impressum: Angaben je Instanz aus der Umgebung (PORTAL_IMPRESSUM_…). */
export default function Impressum({ impressum: i }: { impressum: Angaben }) {
    return (
        <>
            <Titel>Impressum</Titel>
            <article className="lesetext">
                <h1>Impressum</h1>
                {i.operator ? (
                    <dl className="fakten">
                        <dt>Betreiber</dt>
                        <dd>{i.operator}</dd>
                        {i.address ? (
                            <>
                                <dt>Adresse</dt>
                                <dd className="whitespace-pre-line">
                                    {i.address}
                                </dd>
                            </>
                        ) : null}
                        {i.email ? (
                            <>
                                <dt>Kontakt</dt>
                                <dd>
                                    <a href={`mailto:${i.email}`}>{i.email}</a>
                                </dd>
                            </>
                        ) : null}
                        {i.privacy_email ? (
                            <>
                                <dt>Datenschutz</dt>
                                <dd>
                                    <a href={`mailto:${i.privacy_email}`}>
                                        {i.privacy_email}
                                    </a>
                                </dd>
                            </>
                        ) : null}
                    </dl>
                ) : (
                    <Alert variant="warning">
                        Für diese Instanz sind noch keine Angaben hinterlegt.
                        Der Betrieb trägt sie in der Umgebung ein
                        (PORTAL_IMPRESSUM_BETREIBER und weitere).
                    </Alert>
                )}
                <h2>Hinweise</h2>
                <p>
                    Für die Inhalte zu Lernenden ist die Schule verantwortlich.
                    Bei Fragen zu Noten oder Absenzen wenden Sie sich bitte an
                    die Lehrperson.
                </p>
                <p>
                    Weiteres unter <Link href="/rechtliches">Rechtliches</Link>{' '}
                    und <Link href="/datenschutz">Datenschutz</Link>.
                </p>
            </article>
        </>
    );
}
