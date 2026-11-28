import {
    useEffect,
    useLayoutEffect,
    useRef,
    useState,
    type ElementType,
    type PropsWithChildren,
} from 'react';
import { cn } from '@/lib/utils';

/**
 * `useLayoutEffect` on the client, `useEffect` on the server.
 *
 * The layout effect is the point: it runs before the browser paints, so
 * the element can be hidden between hydration and the observer being
 * attached without the reader seeing it appear and then vanish. React
 * warns about `useLayoutEffect` during server rendering, hence the swap.
 */
const useBeforePaint =
    typeof window === 'undefined' ? useEffect : useLayoutEffect;

/**
 * Reveals its children as they are scrolled to.
 *
 * Deliberately *not* the CSS-only `animate-rise` the hero uses: that one
 * fires on load, which for a section three screens down means the reader
 * arrives after the animation has already finished and the page feels
 * static. This one waits for the section to be in view.
 *
 * The element renders with no `data-revealed` attribute at all, so the
 * server's HTML — and the page a visitor gets if the bundle fails — is
 * the visible state. Only once this is running on the client does it
 * hide anything.
 */
export function Reveal({
    children,
    className,
    as: Tag = 'div',
    delay = 0,
}: PropsWithChildren<{
    className?: string;
    as?: ElementType;
    /** Milliseconds, for staggering siblings. */
    delay?: number;
}>) {
    const ref = useRef<HTMLElement>(null);
    const [revealed, setRevealed] = useState<boolean | null>(null);

    useBeforePaint(() => {
        const node = ref.current;

        if (!node) return;

        // Somebody who asked for less motion gets the content, not the
        // transition — and never the hidden state, which would depend on
        // an observer firing to undo it.
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            setRevealed(true);

            return;
        }

        // Already on screen on arrival: show it now. Hiding it first and
        // waiting a frame for the observer is a visible flash.
        const box = node.getBoundingClientRect();

        if (box.top < window.innerHeight * 0.9) {
            setRevealed(true);

            return;
        }

        setRevealed(false);

        const observer = new IntersectionObserver(
            (entries) => {
                if (!entries.some((entry) => entry.isIntersecting)) return;

                setRevealed(true);
                observer.disconnect();
            },
            // A little before the edge, so the section has settled by the
            // time it is properly in view.
            { rootMargin: '0px 0px -12% 0px', threshold: 0.01 },
        );

        observer.observe(node);

        return () => observer.disconnect();
    }, []);

    return (
        <Tag
            ref={ref}
            className={cn('reveal', className)}
            data-revealed={revealed === false ? 'false' : undefined}
            style={
                delay && revealed !== true
                    ? { transitionDelay: `${delay}ms` }
                    : undefined
            }
        >
            {children}
        </Tag>
    );
}
