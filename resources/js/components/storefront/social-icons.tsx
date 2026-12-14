/**
 * Network marks that `lucide-react` does not carry.
 *
 * Lucide dropped most brand glyphs, and Instagram and Facebook are the
 * two it still ships — TikTok is not among them. Drawn here at the same
 * 24-unit grid and `currentColor` stroke-free fill as the rest, so it
 * sits at the same weight beside them in the footer rather than reading
 * as a heavier logo.
 */
export function TikTok({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="currentColor"
            aria-hidden="true"
            focusable="false"
            className={className}
        >
            <path d="M16.5 2h-2.6v13.3a2.5 2.5 0 1 1-2.1-2.5v-2.7a5.2 5.2 0 1 0 4.7 5.2V8.9a6.2 6.2 0 0 0 3.5 1.1V7.3a3.6 3.6 0 0 1-3.5-3.6V2Z" />
        </svg>
    );
}
