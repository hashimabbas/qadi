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
            {error && (
                <span className="mt-2 block text-xs text-burgundy-light">
                    {error}
                </span>
            )}
        </label>
    );
}
