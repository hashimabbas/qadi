import { ChevronDown } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * The storefront's form furniture.
 *
 * Checkout and the contact page are the only two places a customer types
 * anything, and a field that looks different on one of them reads as a
 * different shop. One definition, so they cannot drift.
 */
export const inputClass = cn(
    'h-12 w-full rounded-sm border border-gold/25 bg-midnight/60 px-4',
    'text-sand placeholder:text-sand/30',
    'transition-colors outline-none focus:border-gold',
);

/** The same frame as a single-line input, for a textarea or a select. */
export const fieldClass = cn(
    'w-full rounded-sm border border-gold/25 bg-midnight/60 px-4 py-3',
    'text-sand placeholder:text-sand/30',
    'transition-colors outline-none focus:border-gold',
);

export function Fieldset({
    legend,
    children,
}: {
    legend: string;
    children: React.ReactNode;
}) {
    return (
        <fieldset>
            <legend className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                {legend}
            </legend>
            <div className="mt-5 space-y-5">{children}</div>
        </fieldset>
    );
}

export function Field({
    label,
    hint,
    error,
    children,
}: {
    label: string;
    hint?: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <label className="block">
            <span className="mb-2 flex items-baseline justify-between gap-3">
                <span className="text-sm text-sand/80">{label}</span>
                {hint && <span className="text-xs text-sand/40">{hint}</span>}
            </span>
            {children}
            {/* `role="alert"` for two reasons: a screen reader is told
                what the server rejected, and the checkout page finds the
                first one of these to scroll a rejected field into view. */}
            {error && (
                <span
                    role="alert"
                    className="mt-2 block text-xs text-burgundy-light"
                >
                    {error}
                </span>
            )}
        </label>
    );
}

/**
 * A native `<select>` wearing the brand's frame.
 *
 * Native on purpose — on a phone it opens the system picker, which beats
 * any list this shop could draw, and the governorate list is long. What
 * is replaced is only the chrome: the browser's own arrow is a grey
 * system glyph, and an `<option>` inherits the operating system's menu
 * colours rather than the page's, so both are set here instead of being
 * repeated at every call site.
 */
export function Select({
    className,
    children,
    ...props
}: React.ComponentProps<'select'>) {
    return (
        <span className="relative block">
            <select
                {...props}
                className={cn(
                    'h-12 w-full appearance-none rounded-sm border border-gold/25 bg-midnight/60',
                    'ps-4 pe-11 text-sm text-sand',
                    'transition-colors outline-none focus:border-gold',
                    '[&_option]:bg-midnight [&_option]:text-sand',
                    className,
                )}
            >
                {children}
            </select>
            <ChevronDown
                aria-hidden="true"
                className="pointer-events-none absolute end-4 top-1/2 size-4 -translate-y-1/2 text-gold/70"
            />
        </span>
    );
}
