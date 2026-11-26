import type { PropsWithChildren } from 'react';
import { SiteFooter } from '@/components/storefront/site-footer';
import { SiteHeader } from '@/components/storefront/site-header';

export default function StorefrontLayout({ children }: PropsWithChildren) {
    return (
        <div className="flex min-h-screen flex-col bg-midnight text-sand">
            <SiteHeader />
            <main className="flex-1">{children}</main>
            <SiteFooter />
        </div>
    );
}
