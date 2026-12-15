import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

// The fallback is the house, not the framework: with `VITE_APP_NAME`
// unset every tab in the shop read "— Laravel".
const appName = import.meta.env.VITE_APP_NAME || 'QADI';

/*
 * The storefront's own pages, by component name.
 *
 * They carry their own chrome — `StorefrontLayout`, with the brand header
 * and footer — so they take no layout from here. The starter kit's sidebar
 * shell belongs to the signed-in account area alone; left as the default it
 * wraps a shop page in a second layout, and because Inertia renders on the
 * server the wrong chrome ships in the HTML rather than appearing late.
 *
 * **A new storefront page must be added to this list.** Nothing enforces it,
 * and the failure looks like a page that works perfectly and is wearing the
 * wrong clothes — see TRAPS.
 */
const storefrontPages = [
    'welcome',
    'about/',
    'shop/',
    'products/',
    'cart/',
    'checkout/',
    'orders/',
    'legal/',
    'contact/',
];

function isStorefront(name: string): boolean {
    return storefrontPages.some((page) =>
        page.endsWith('/') ? name.startsWith(page) : name === page,
    );
}

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case isStorefront(name):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#c58f47',
    },
});
