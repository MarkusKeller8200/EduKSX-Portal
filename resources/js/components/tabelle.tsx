import { Table } from '@eduksx/ui';
import type { ReactNode } from 'react';

/** Tabelle aus @eduksx/ui; «stapelt» macht aus Zeilen auf dem Handy Blöcke. */
export default function Tabelle({
    className = '',
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={`tabelle-wrap ${className}`.trim()}>
            <Table scrollLabel="Tabelle, seitlich verschiebbar">
                {children}
            </Table>
        </div>
    );
}
