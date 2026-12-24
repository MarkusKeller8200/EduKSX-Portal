import { AlertDialog, Button, type ButtonProps } from '@eduksx/ui';
import { type ReactNode, useState } from 'react';

/** Taste, die vor einem unumkehrbaren Schritt nachfragt. */
export default function Rueckfrage({
    frage,
    folge,
    tun,
    knopf,
    children,
    ...taste
}: {
    frage: string;
    folge?: string;
    /** Verb auf der bestätigenden Taste */
    knopf: string;
    tun: () => void;
    children: ReactNode;
} & Omit<ButtonProps, 'onClick' | 'children'>) {
    const [offen, setOffen] = useState(false);
    return (
        <>
            <Button {...taste} onClick={() => setOffen(true)}>
                {children}
            </Button>
            <AlertDialog
                open={offen}
                onOpenChange={setOffen}
                title={frage}
                description={folge}
                confirmLabel={knopf}
                tone="destructive"
                onConfirm={tun}
            />
        </>
    );
}
