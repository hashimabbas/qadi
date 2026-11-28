import { Link } from '@inertiajs/react';
import { Gift } from 'lucide-react';
import { PerfumeBottle } from '@/components/storefront/perfume-bottle';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { ProductCard as ProductCardData } from '@/types/catalog';

/**
 * A fragrance in a catalogue grid.
 *
 * Falls back to the vector bottle when a product has no photography yet,
 * so a half-filled catalogue still looks deliberate rather than broken.
 */
export function ProductCard({ product }: { product: ProductCardData }) {
    const { t, url } = useTranslations();

    return (
        <Link
            href={url(`/products/${product.slug}`)}
            className={cn(
                'group relative flex flex-col overflow-hidden rounded-sm border border-gold/15',
                'bg-gradient-to-b from-[#0B1745] to-[#070F38]',
                'transition-all duration-500 hover:border-gold/55',
                'hover:shadow-[0_28px_60px_-28px_rgba(197,143,71,0.45)]',
                // The whole card is one link, so the ring belongs on the
                // card rather than on the name inside it.
                'focus-visible:border-gold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold',
            )}
        >
            <span
                aria-hidden="true"
                className="absolute inset-x-0 top-0 z-10 h-px scale-x-0 bg-gradient-to-r from-transparent via-gold to-transparent transition-transform duration-500 group-hover:scale-x-100"
            />

            <div className="relative flex items-center justify-center px-8 pt-8">
                {product.discountPercentage !== null && (
                    <span className="absolute start-4 top-4 z-10 rounded-sm bg-burgundy px-2.5 py-1 text-[0.65rem] font-semibold tracking-wider text-sand">
                        −{product.discountPercentage}%
                    </span>
                )}

                {!product.inStock && (
                    <span className="absolute end-4 top-4 z-10 rounded-sm border border-sand/30 bg-midnight/80 px-2.5 py-1 text-[0.6rem] tracking-[0.15em] text-sand/70 uppercase">
                        {t('shop.sold_out')}
                    </span>
                )}

                <div
                    className={cn(
                        'relative h-56 w-28 transition-transform duration-700 group-hover:-translate-y-1.5',
                        !product.inStock && 'opacity-50',
                    )}
                >
                    <div
                        aria-hidden="true"
                        className="absolute inset-0 -z-10 rounded-full bg-gold/10 opacity-0 blur-3xl transition-opacity duration-700 group-hover:opacity-100"
                    />
                    {product.image ? (
                        <img
                            src={product.image.card}
                            alt=""
                            loading="lazy"
                            decoding="async"
                            className="h-full w-full object-contain"
                        />
                    ) : (
                        <PerfumeBottle />
                    )}
                </div>
            </div>

            <div className="flex flex-1 flex-col p-8 pt-6 text-center">
                {product.family && (
                    <p className="text-[0.66rem] tracking-[0.26em] text-gold/80 uppercase">
                        {product.family.name}
                    </p>
                )}

                <h3 className="mt-3 text-xl font-medium text-sand">
                    {product.name}
                </h3>

                {product.tagline && (
                    <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-sand/55">
                        {product.tagline}
                    </p>
                )}

                {product.sizes.length > 0 && (
                    <p className="mt-4 text-xs tracking-[0.12em] text-sand/45">
                        {product.sizes.map((size) => `${size} ml`).join(' · ')}
                    </p>
                )}

                <div className="mt-auto flex items-baseline justify-center gap-3 pt-6">
                    {product.compareAtPrice && (
                        <span className="text-sm text-sand/40 line-through">
                            {product.compareAtPrice.formatted}
                        </span>
                    )}
                    {product.price && (
                        <span className="font-medium text-champagne">
                            {product.hasMultipleSizes && (
                                <span className="me-1 text-xs text-sand/50">
                                    {t('shop.from_price')}
                                </span>
                            )}
                            {product.price.formatted}
                        </span>
                    )}
                </div>

                {/* The boxed price belongs on the card, not only on the
                    product page: a customer comparing a grid should see
                    both numbers before clicking into one fragrance. */}
                {product.boxPrice && (
                    <p className="mt-2 flex items-center justify-center gap-1.5 text-xs text-sand/45">
                        <Gift
                            className="size-3.5 text-gold/70"
                            strokeWidth={1.4}
                        />
                        {/* `shop.with_gift_box` was written in both
                            languages and then never called: this line was
                            English prose in the component, so an Arabic
                            reader got "with gift box" mid-sentence. */}
                        {t('shop.with_gift_box', {
                            price: product.boxPrice.formatted,
                        })}
                    </p>
                )}
            </div>
        </Link>
    );
}

/**
 * The card's own silhouette, shown while a filtered grid is being
 * fetched.
 *
 * It mirrors the real card's box so the grid does not resize when the
 * results land, and it lives here rather than in the shop page so the
 * two cannot drift apart.
 */
export function ProductCardSkeleton() {
    return (
        <div
            aria-hidden="true"
            className="flex flex-col overflow-hidden rounded-sm border border-gold/10 bg-gradient-to-b from-[#0B1745] to-[#070F38]"
        >
            <div className="flex items-center justify-center px-8 pt-8">
                <div className="h-56 w-28 skeleton rounded-sm bg-gold/5" />
            </div>
            <div className="flex flex-col items-center gap-3 p-8 pt-6">
                <div className="h-2 w-20 skeleton rounded-full bg-gold/5" />
                <div className="h-4 w-36 skeleton rounded-full bg-gold/5" />
                <div className="h-3 w-48 skeleton rounded-full bg-gold/5" />
                <div className="mt-4 h-4 w-24 skeleton rounded-full bg-gold/5" />
            </div>
        </div>
    );
}
