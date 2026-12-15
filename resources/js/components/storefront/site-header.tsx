import { Link, router, usePage } from '@inertiajs/react';
import { Menu, ShoppingCart, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { QadiLockup } from '@/components/brand/qadi-mark';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Paths, not words: the labels come from `storefront.nav`.
 *
 * `/collection` is **not** here. There has never been a route for it —
 * the item 404'd in the header of every page, as did the home page's
 * primary gold button, and nothing failed because nothing tested a
 * link's destination. The shop *is* the collection: `shop.eyebrow` reads
 * "The Collection" and `shop.heading` "Every Fragrance". `nav.collection`
 * stays in both languages, for the day a curated page exists.
 */
const navigation = [
    { key: 'home', href: '/' },
    { key: 'shop', href: '/shop' },
    { key: 'about', href: '/about' },
    { key: 'contact', href: '/contact' },
];

/**
 * Whether a nav item is the page being read.
 *
 * Home matches only itself; the others match their own subtree, so
 * `/shop?family=woody` still lights Shop. The query string is dropped —
 * a filtered shop is the shop.
 *
 * `home` is passed in rather than inferred from the href, and that is
 * the whole reason this is a named function. In English home resolves to
 * `/`, so testing `href === '/'` worked; in Arabic it resolves to `/ar`,
 * every Arabic path sits inside it, and the live page lit Home *and*
 * Shop at once on `/ar/shop`. Which item is home is a fact about the
 * list above, not about the string the locale builds from it.
 */
function isCurrent(current: string, target: string, home: boolean): boolean {
    const path = current.split('?')[0].replace(/\/$/, '') || '/';
    const href = target.replace(/\/$/, '') || '/';

    return home ? path === href : path === href || path.startsWith(`${href}/`);
}

export function SiteHeader() {
    const { t, url } = useTranslations();
    const [scrolled, setScrolled] = useState(false);
    const [open, setOpen] = useState(false);
    const page = usePage<{ cartCount: number }>();

    // Shared from the server on every page, so the badge is always in
    // step with the bag without the header fetching anything itself.
    const cartCount = page.props.cartCount ?? 0;

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 16);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    // The drawer must not survive a navigation. Inertia keeps this
    // component mounted between pages, so without this the menu stays
    // open over whatever was just opened from it.
    useEffect(() => router.on('navigate', () => setOpen(false)), []);

    // Escape closes it, and the page behind it does not scroll while it
    // is open — on a phone the body scrolling under a fixed drawer is the
    // single most common way a menu feels broken.
    useEffect(() => {
        if (!open) return;

        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape') setOpen(false);
        };

        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKey);

        return () => {
            document.body.style.overflow = previous;
            window.removeEventListener('keydown', onKey);
        };
    }, [open]);

    return (
        <>
            {/* First thing in the tab order: a keyboard reader should not
                have to walk the whole menu to reach the page. */}
            <a
                href="#main"
                className={cn(
                    'sr-only focus:not-sr-only',
                    'focus:fixed focus:start-4 focus:top-4 focus:z-100',
                    'focus:rounded-sm focus:bg-gold focus:px-4 focus:py-2',
                    'focus:text-xs focus:font-semibold focus:tracking-[0.18em] focus:text-midnight focus:uppercase',
                )}
            >
                {t('nav.skip')}
            </a>

            <header
                className={cn(
                    'fixed inset-x-0 top-0 z-50 transition-all duration-500',
                    scrolled || open
                        ? 'border-b border-gold/15 bg-midnight/85 backdrop-blur-xl'
                        : 'border-b border-transparent',
                )}
            >
                <div className="mx-auto flex h-20 max-w-[1400px] items-center justify-between gap-6 px-5 sm:px-8">
                    <Link
                        href={url('/')}
                        aria-label={t('nav.brand_home')}
                        className="shrink-0"
                    >
                        <QadiLockup markClassName="h-10" wordClassName="h-4" />
                    </Link>

                    <nav className="hidden items-center gap-9 lg:flex">
                        {navigation.map((item) => {
                            const href = url(item.href);
                            const current = isCurrent(
                                page.url,
                                href,
                                item.href === '/',
                            );

                            return (
                                <Link
                                    key={item.key}
                                    href={href}
                                    aria-current={current ? 'page' : undefined}
                                    className={cn(
                                        'relative py-1 text-[0.78rem] tracking-[0.22em] uppercase transition-colors',
                                        current
                                            ? 'text-gold'
                                            : 'text-sand/80 hover:text-gold',
                                        'after:absolute after:inset-x-0 after:-bottom-0.5 after:h-px',
                                        'after:origin-center after:bg-gold',
                                        'after:transition-transform after:duration-300',
                                        current
                                            ? 'after:scale-x-100'
                                            : 'after:scale-x-0 hover:after:scale-x-100',
                                    )}
                                >
                                    {t(`nav.${item.key}`)}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="flex items-center gap-1">
                        <LanguageSwitch />
                        <BagButton href={url('/cart')} count={cartCount} />
                        <button
                            type="button"
                            onClick={() => setOpen((v) => !v)}
                            aria-label={t(
                                open ? 'nav.close_menu' : 'nav.open_menu',
                            )}
                            aria-expanded={open}
                            aria-controls="site-menu"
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

                {/* Mobile drawer. `grid-template-rows` rather than a
                    max-height guess: the old `max-h-96` was a number that
                    happened to fit five items and would have clipped the
                    sixth. */}
                <div
                    id="site-menu"
                    className={cn(
                        'grid overflow-hidden border-t bg-midnight/95 backdrop-blur-xl lg:hidden',
                        'transition-[grid-template-rows,opacity] duration-400 ease-out',
                        open
                            ? 'grid-rows-[1fr] border-gold/10 opacity-100'
                            : 'grid-rows-[0fr] border-transparent opacity-0',
                    )}
                >
                    <nav className="mx-auto w-full max-w-[1400px] overflow-hidden px-5 py-2 sm:px-8">
                        {navigation.map((item) => {
                            const href = url(item.href);
                            const current = isCurrent(
                                page.url,
                                href,
                                item.href === '/',
                            );

                            return (
                                <Link
                                    key={item.key}
                                    href={href}
                                    aria-current={current ? 'page' : undefined}
                                    tabIndex={open ? undefined : -1}
                                    className={cn(
                                        'flex items-center justify-between border-b border-gold/10 py-4',
                                        'text-sm tracking-[0.22em] uppercase last:border-0',
                                        current
                                            ? 'text-gold'
                                            : 'text-sand/85 hover:text-gold',
                                    )}
                                >
                                    {t(`nav.${item.key}`)}
                                    {current && (
                                        <span
                                            aria-hidden="true"
                                            className="size-1.5 rounded-full bg-gold"
                                        />
                                    )}
                                </Link>
                            );
                        })}
                    </nav>
                </div>
            </header>
        </>
    );
}

/**
 * The bag, with its count.
 *
 * It used to be a grey glyph with a 1rem dot pinned to its corner,
 * sitting between a language pill and a menu icon — three small shapes
 * of equal weight, one of which was the only way to pay. An empty bag
 * can be quiet furniture, but a bag holding something is the live thread
 * of an order and should look like it: once there is anything in it the
 * glyph becomes a gold-bordered pill with the number set beside it in
 * full, readable at arm's length and legible past nine, which the dot
 * was not — it said "9+".
 *
 * The count is announced rather than only drawn: adding to the bag keeps
 * the reader on the product page, and a badge quietly changing from 1 to
 * 2 in a corner is the only confirmation a screen reader would get.
 */
function BagButton({ href, count }: { href: string; count: number }) {
    const { t, choice } = useTranslations();
    const previous = useRef(count);
    const changed = previous.current !== count;

    useEffect(() => {
        previous.current = count;
    }, [count]);

    const filled = count > 0;

    return (
        <Link
            href={href}
            aria-label={t('nav.cart')}
            className={cn(
                // 44px, not 40: the smallest target a thumb hits
                // reliably, and most of this shop's customers are
                // holding a phone.
                'relative flex h-11 items-center gap-2 rounded-full transition-colors',
                filled
                    ? 'border border-gold/45 bg-gold/10 px-3.5 text-gold hover:border-gold hover:bg-gold/20'
                    : 'w-11 justify-center text-sand/80 hover:text-gold',
            )}
        >
            <ShoppingCart className="size-[1.15rem] shrink-0" />
            {filled && (
                <span
                    aria-hidden="true"
                    // The word, not only the glyph, once there is an
                    // order in progress: an icon alone asks the customer
                    // to recognise it, and the one thing they must press
                    // to pay should not be a guess. Dropped below `lg`,
                    // where the pill shares the row with the language
                    // switch and the menu button.
                    className="hidden text-[0.68rem] font-semibold tracking-[0.18em] uppercase lg:inline"
                >
                    {t('nav.cart')}
                </span>
            )}
            {filled && (
                <span
                    // Re-keyed on the count so the animation replays on
                    // every change rather than only on the first one.
                    key={count}
                    aria-hidden="true"
                    className={cn(
                        'text-[0.8rem] font-semibold tabular-nums',
                        changed && 'animate-pop',
                    )}
                >
                    {count}
                </span>
            )}
            <span aria-live="polite" className="sr-only">
                {choice('cart.bottles', count)}
            </span>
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
            // Was hidden below `sm`, which meant the only control that
            // switches language disappeared on exactly the devices most
            // of this shop's customers use.
            className={cn(
                'grid h-9 min-w-9 place-items-center rounded-full border border-gold/30 px-3',
                'text-[0.7rem] tracking-[0.14em] text-sand/75 uppercase',
                'transition-colors hover:border-gold hover:text-gold',
            )}
            aria-label={t('language.switch', { language: other.label })}
        >
            {other.label}
        </a>
    );
}
