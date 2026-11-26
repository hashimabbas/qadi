import { cn } from '@/lib/utils';

/**
 * The thin gold rule with a diamond at its centre, used throughout the
 * brand book to separate a title from its subtitle.
 */
export function GoldDivider({
    className,
    width = 'w-40',
}: {
    className?: string;
    width?: string;
}) {
    return (
        <span
            className={cn('inline-flex items-center gap-3', className)}
            aria-hidden="true"
        >
            <span
                className={cn(
                    'h-px bg-gradient-to-r from-transparent to-gold/70',
                    width,
                )}
            />
            <svg viewBox="0 0 12 12" className="size-2 shrink-0 fill-gold">
                <path d="M6 0 12 6 6 12 0 6Z" />
            </svg>
            <span
                className={cn(
                    'h-px bg-gradient-to-l from-transparent to-gold/70',
                    width,
                )}
            />
        </span>
    );
}

/** Small uppercase label that sits above a section heading. */
export function Eyebrow({
    children,
    className,
}: {
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <p
            className={cn(
                'text-[0.7rem] font-medium tracking-[0.35em] text-gold uppercase',
                className,
            )}
        >
            {children}
        </p>
    );
}

/**
 * The faint geometric lattice seen behind the "Thank You" plate in the
 * brand book. Rendered as a tiling SVG pattern at very low opacity.
 */
export function LatticeBackdrop({ className }: { className?: string }) {
    return (
        <svg
            className={cn(
                'pointer-events-none absolute inset-0 h-full w-full opacity-[0.07]',
                className,
            )}
            aria-hidden="true"
        >
            <defs>
                <pattern
                    id="qadi-lattice"
                    width="72"
                    height="72"
                    patternUnits="userSpaceOnUse"
                >
                    <g fill="none" stroke="#C58F47" strokeWidth="1">
                        <circle cx="0" cy="36" r="26" />
                        <circle cx="72" cy="36" r="26" />
                        <circle cx="36" cy="0" r="26" />
                        <circle cx="36" cy="72" r="26" />
                        <circle cx="36" cy="36" r="26" />
                    </g>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#qadi-lattice)" />
        </svg>
    );
}

/** A soft golden light shaft, as in the hero of the reference designs. */
export function LightShaft({ className }: { className?: string }) {
    return (
        <div
            aria-hidden="true"
            className={cn(
                'pointer-events-none absolute origin-top',
                'bg-[conic-gradient(from_180deg_at_50%_0%,transparent_0deg,rgba(222,198,172,0.16)_8deg,transparent_18deg)]',
                'blur-[2px]',
                className,
            )}
        />
    );
}
