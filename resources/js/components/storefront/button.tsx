import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/**
 * The storefront's two buttons.
 *
 * Both shapes existed already — in `welcome.tsx` as components, and then
 * hand-written again on the bag's checkout link, the empty-bag link, the
 * product page's add-to-bag and the shop's reset. They had drifted: three
 * different heights, two different shadows, and only one of them had the
 * gold sweep. One definition each, usable as a link or a button.
 *
 * `size` exists because the same gold is needed full-width inside the
 * summary panel and inline in the hero.
 */
const base = cn(
    'group relative inline-flex items-center justify-center overflow-hidden rounded-sm',
    'text-[0.78rem] font-semibold tracking-[0.2em] uppercase',
    'transition-all duration-300',
    'disabled:pointer-events-none disabled:opacity-40',
);

const gold = cn(
    'bg-[image:var(--gradient-gold)] text-midnight',
    'shadow-[0_18px_40px_-18px_rgba(197,143,71,0.7)]',
    'hover:-translate-y-0.5 hover:shadow-[0_22px_50px_-18px_rgba(197,143,71,0.85)]',
);

const ghost = cn(
    'border border-gold/45 font-normal text-champagne',
    'hover:border-gold hover:bg-gold/10',
);

const sizes = {
    md: 'h-12 px-8',
    lg: 'h-13 px-9',
    block: 'h-13 w-full px-8',
} as const;

type Variant = 'gold' | 'ghost';
type Size = keyof typeof sizes;

function classesFor(variant: Variant, size: Size, className?: string) {
    return cn(base, sizes[size], variant === 'gold' ? gold : ghost, className);
}

/** The sweep of light across the gold. Decorative, and gold only. */
function Sheen() {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'absolute inset-0 -translate-x-full',
                'bg-gradient-to-r from-transparent via-white/35 to-transparent',
                'transition-transform duration-700 group-hover:translate-x-full',
            )}
        />
    );
}

export function BrandLink({
    variant = 'gold',
    size = 'lg',
    className,
    children,
    ...props
    // `size` is omitted below: Inertia's `Link` can render as another
    // element, so its props carry that element's `size` — a number on an
    // input — and the intersection with ours collapses to `never`.
}: Omit<ComponentProps<typeof Link>, 'size'> & {
    variant?: Variant;
    size?: Size;
}) {
    return (
        <Link {...props} className={classesFor(variant, size, className)}>
            {variant === 'gold' && <Sheen />}
            {children}
        </Link>
    );
}

export function BrandButton({
    variant = 'gold',
    size = 'lg',
    className,
    children,
    ...props
}: ComponentProps<'button'> & { variant?: Variant; size?: Size }) {
    return (
        <button
            type="button"
            {...props}
            className={classesFor(variant, size, className)}
        >
            {/* Not while disabled: a sold-out button that still catches the
                light reads as something that can be pressed. */}
            {variant === 'gold' && !props.disabled && <Sheen />}
            {children}
        </button>
    );
}
