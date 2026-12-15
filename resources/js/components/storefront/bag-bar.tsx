import { Link } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import { useCartCount } from '@/hooks/use-cart-count';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * The way back to the bag, drawn rather than implied.
 *
 * The bag had exactly one route to it: a small glyph in the top corner.
 * Adding a bottle flashed a toast for four and a half seconds, and then
 * the screen said nothing at all about how to pay — the customer was
 * left to work out that the order continues from an icon above the fold.
 * On a phone, where roughly seven in ten of this shop's customers are,
 * that corner is also the furthest point from the thumb.
 *
 * So the bag says so itself, in the flow of the page, whenever it holds
 * something. Nothing here decides anything: `cartCount` is the same
 * shared prop the header badge has always read.
 */

/**
 * The sentence and the button, in a row. Nothing when the bag is empty —
 * every caller would otherwise repeat the same guard.
 */
export function BagLine({ compact }: { compact?: boolean }) {
    const { t, url, choice } = useTranslations();
    const count = useCartCount();

    if (count === 0) return null;

    return (
        <div className="flex items-center gap-3">
            <ShoppingCart
                aria-hidden="true"
                className="size-[1.1rem] shrink-0 text-gold"
            />

            <p
                className={cn(
                    'min-w-0 flex-1 truncate text-sand/85',
                    compact ? 'text-xs' : 'text-[0.82rem]',
                )}
            >
                {choice('cart.in_bag', count)}
            </p>

            <Link
                href={url('/cart')}
                className={cn(
                    'inline-flex shrink-0 items-center rounded-sm border border-gold/50 bg-gold/10',
                    // A 44px thumb target, not a text link. The control
                    // that continues the order should not be the
                    // smallest thing in the row.
                    'h-11 px-5 text-[0.72rem] font-semibold tracking-[0.18em] text-champagne uppercase',
                    'transition-colors hover:border-gold hover:bg-gold/20 hover:text-gold',
                )}
            >
                {t('cart.go_to_bag')}
            </Link>
        </div>
    );
}

/**
 * Pinned to the bottom of a phone while browsing, so the bag is never
 * more than one thumb away. Hidden on a desktop, where the header pill
 * is already in view and nothing is out of reach.
 *
 * Not for the product page: that page has its own bottom bar, and two
 * fixed bars would sit on top of each other.
 */
export function BagBar() {
    const count = useCartCount();

    if (count === 0) return null;

    return (
        <div
            className={cn(
                'fixed inset-x-0 bottom-0 z-40 lg:hidden',
                'border-t border-gold/20 bg-midnight/95 backdrop-blur-xl',
                // An iPhone's home-bar gesture area sits under a bar
                // flush to the bottom edge and takes the tap with it.
                'px-5 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]',
            )}
        >
            <BagLine compact />
        </div>
    );
}

/**
 * Room for `BagBar` to sit over, since a fixed bar covers the end of the
 * page — on the shop grid, the last row of bottles.
 */
export function BagBarSpacer() {
    const count = useCartCount();

    return count === 0 ? null : (
        <div aria-hidden="true" className="h-24 lg:hidden" />
    );
}

/**
 * The same line as a panel in the page, used directly under the
 * add-to-bag button — where "and now what?" is actually asked.
 */
export function BagNotice({ className }: { className?: string }) {
    const count = useCartCount();

    if (count === 0) return null;

    return (
        <div
            className={cn(
                'rounded-sm border border-gold/25 bg-gold/[0.06] px-4 py-3',
                className,
            )}
        >
            <BagLine />
        </div>
    );
}
