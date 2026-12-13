import { useEffect, useState } from 'react';
import { Toaster as Sonner, type ToasterProps } from 'sonner';
import { useFlashToast } from '@/hooks/use-flash-toast';

function Toaster({ ...props }: ToasterProps) {
    useFlashToast();

    /**
     * The toaster sits outside the Inertia page, so it cannot read the
     * shared `locale` prop — it reads the `dir` the Blade layout already
     * wrote on `<html>` instead. Read after mount, not during render, so
     * the server's HTML and the browser's first paint agree.
     *
     * It matters because a toast pinned to the bottom right of an Arabic
     * page lands on the far side from everything else on it.
     */
    const [rtl, setRtl] = useState(false);

    useEffect(() => {
        setRtl(document.documentElement.dir === 'rtl');
    }, []);

    return (
        <Sonner
            theme="dark"
            dir={rtl ? 'rtl' : 'ltr'}
            className="toaster group"
            position={rtl ? 'bottom-left' : 'bottom-right'}
            // Long enough to read a confirmation in either language
            // without being long enough to sit over the checkout button.
            duration={4500}
            // On a phone the bottom edge now belongs to a bar — the
            // product page's buy bar, the bag's checkout bar, the bag
            // line while browsing. A toast resting on the default inset
            // lands on top of the one control it is telling the customer
            // to press. Lifted clear of the tallest of them.
            mobileOffset={{ bottom: '9.5rem' }}
            closeButton
            style={
                {
                    '--normal-bg': 'var(--popover)',
                    '--normal-text': 'var(--popover-foreground)',
                    '--normal-border': 'var(--border)',
                    '--border-radius': 'var(--radius)',
                } as React.CSSProperties
            }
            {...props}
        />
    );
}

export { Toaster };
