import { Link, usePage } from '@inertiajs/react';
import { Menu, ShoppingBag, User, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { QadiLockup } from '@/components/brand/qadi-mark';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** Paths, not words: the labels come from `storefront.nav`. */
const navigation = [
    { key: 'home', href: '/' },
    { key: 'collection', href: '/collection' },
    { key: 'shop', href: '/shop' },
    { key: 'about', href: '/about' },
    { key: 'contact', href: '/contact' },
];

export function SiteHeader() {
    const { t, url } = useTranslations();
    const [scrolled, setScrolled] = useState(false);
    const [open, setOpen] = useState(false);

    // Shared from the server on every page, so the badge is always in
    // step with the bag without the header fetching anything itself.
    const cartCount = usePage<{ cartCount: number }>().props.cartCount ?? 0;

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 16);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    return (
        <header
            className={cn(
                'fixed inset-x-0 top-0 z-50 transition-all duration-500',
                scrolled
                    ? 'border-b border-gold/15 bg-midnight/85 backdrop-blur-xl'
                    : 'border-b border-transparent',
            )}
        >
            <div className="mx-auto flex h-20 max-w-[1400px] items-center justify-between gap-6 px-5 sm:px-8">
                <Link href={url('/')} aria-label={t('nav.brand_home')}>
                    <QadiLockup markClassName="h-10" wordClassName="h-4" />
                </Link>

                <nav className="hidden items-center gap-9 lg:flex">
                    {navigation.map((item) => (
                        <Link
                            key={item.key}
                            href={url(item.href)}
                            className={cn(
                                'relative py-1 text-[0.78rem] tracking-[0.22em] uppercase',
                                'text-sand/80 transition-colors hover:text-gold',
                                'after:absolute after:inset-x-0 after:-bottom-0.5 after:h-px',
                                'after:origin-center after:scale-x-0 after:bg-gold',
                                'after:transition-transform after:duration-300 hover:after:scale-x-100',
                            )}
                        >
                            {t(`nav.${item.key}`)}
                        </Link>
                    ))}
                </nav>

                <div className="flex items-center gap-1">
                    <LanguageSwitch />
                    <IconButton label={t('nav.account')} href="/login">
                        <User className="size-[1.15rem]" />
                    </IconButton>
                    <IconButton
                        label={t('nav.cart')}
                        href={url('/cart')}
                        badge={cartCount}
                    >
                        <ShoppingBag className="size-[1.15rem]" />
                    </IconButton>
                    <button
                        type="button"
                        onClick={() => setOpen((v) => !v)}
                        aria-label={t(
                            open ? 'nav.close_menu' : 'nav.open_menu',
                        )}
                        aria-expanded={open}
                        className="ms-1 grid size-10 place-items-center text-sand/80 transition-colors hover:text-gold lg:hidden"
                    >
                        {open ? (
                            <X className="size-5" />
                        ) : (
                            <Menu className="size-5" />
                        )}
                    </button>
                </div>
            </div>

            {/* Mobile drawer */}
            <div
                className={cn(
                    'overflow-hidden border-t border-gold/10 bg-midnight/95 backdrop-blur-xl lg:hidden',
                    'transition-[max-height,opacity] duration-400',
                    open ? 'max-h-96 opacity-100' : 'max-h-0 opacity-0',
                )}
            >
                <nav className="mx-auto flex max-w-[1400px] flex-col px-5 py-2 sm:px-8">
                    {navigation.map((item) => (
                        <Link
                            key={item.key}
                            href={url(item.href)}
                            onClick={() => setOpen(false)}
                            className="border-b border-gold/10 py-4 text-sm tracking-[0.22em] text-sand/85 uppercase last:border-0 hover:text-gold"
                        >
                            {t(`nav.${item.key}`)}
                        </Link>
                    ))}
                </nav>
            </div>
        </header>
    );
}

function IconButton({
    children,
    label,
    href,
    badge,
}: {
    children: React.ReactNode;
    label: string;
    href: string;
    badge?: number;
}) {
    return (
        <Link
            href={href}
            aria-label={label}
            className="relative grid size-10 place-items-center text-sand/80 transition-colors hover:text-gold"
        >
            {children}
            {badge !== undefined && badge > 0 && (
                <span className="absolute end-1 top-1 grid size-4 place-items-center rounded-full bg-gold text-[0.6rem] font-semibold text-midnight">
                    {badge}
                </span>
            )}
        </Link>
    );
}

/**
 * Swaps the language without leaving the page.
 *
 * A full page visit, not an Inertia one: the language lives in the URL
 * and in the `lang`/`dir` attributes of the document itself, which only
 * a real navigation rewrites.
 */
function LanguageSwitch() {
    const { t, locale } = useTranslations();
    const { url: currentPath } = usePage();

    const other = locale.supported.find((item) => item.code !== locale.current);

    if (!other) return null;

    // Strip whatever prefix is on the current path, then put the other
    // language's prefix on it, so the reader stays where they were.
    const bare = locale.prefix
        ? currentPath.slice(locale.prefix.length) || '/'
        : currentPath;

    const target = other.prefix
        ? other.prefix + (bare === '/' ? '' : bare)
        : bare;

    return (
        <a
            href={target || '/'}
            lang={other.code}
            className="hidden px-3 py-2 text-[0.72rem] tracking-[0.2em] text-sand/70 uppercase transition-colors hover:text-gold sm:block"
            aria-label={t('language.switch', { language: other.label })}
        >
            {other.label}
        </a>
    );
}
