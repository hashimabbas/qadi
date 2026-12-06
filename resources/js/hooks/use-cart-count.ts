import { usePage } from '@inertiajs/react';

/**
 * How many bottles are in the bag, from the prop the server shares on
 * every page.
 *
 * Read through a hook rather than inline, because more than the header
 * needs it now: a page that knows the bag is not empty can draw the way
 * to it, which is the whole answer to "how was the customer supposed to
 * know to press the bag?".
 */
export function useCartCount(): number {
    return usePage<{ cartCount?: number }>().props.cartCount ?? 0;
}
