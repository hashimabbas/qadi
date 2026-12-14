import { Head, Link, router } from '@inertiajs/react';
import {
    Check,
    ChevronLeft,
    Gift,
    Minus,
    Package,
    Plus,
    ShieldCheck,
    Truck,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { BagLine, BagNotice } from '@/components/storefront/bag-bar';
import { BrandButton } from '@/components/storefront/button';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import { PerfumeBottle } from '@/components/storefront/perfume-bottle';
import { ProductCard } from '@/components/storefront/product-card';
import { useCartCount } from '@/hooks/use-cart-count';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type {
    ProductCard as ProductCardData,
    ProductDetail,
    PyramidNote,
    Variant,
} from '@/types/catalog';

interface Props {
    product: ProductDetail;
    related: { data: ProductCardData[] };
}

export default function ProductShow({ product, related }: Props) {
    const { t, url } = useTranslations();
    const [variant, setVariant] = useState<Variant | undefined>(
        () => product.variants.find((v) => v.isDefault) ?? product.variants[0],
    );
    const [quantity, setQuantity] = useState(1);
    const [withBox, setWithBox] = useState(false);
    const [imageIndex, setImageIndex] = useState(0);
    // Tracked here rather than through useForm: the request is sent with
    // `router.post`, whose progress a separate useForm instance would not
    // reflect — the button would never show that it is working.
    //
    // It lives on the page rather than inside the buy bar because there
    // are two of them now — the one in the column and the one pinned to
    // the bottom of a phone — and they must not disagree about whether a
    // request is in flight.
    const [adding, setAdding] = useState(false);

    const activeImage = product.gallery[imageIndex];

    // The sticky bar watches the real buy bar and only appears once it
    // has been scrolled past, so the two are never on screen together.
    const buyBarRef = useRef<HTMLDivElement>(null);

    // Sizes are priced separately, so one size may be sold boxed while
    // another is not. Switching to a size with no box drops the choice
    // rather than carrying a selection the customer cannot buy.
    const boxed = withBox && variant?.boxPrice != null;

    /**
     * Shows the picture of what is actually being bought. Falls back to
     * leaving the gallery alone when that picture was never uploaded —
     * both box slots are optional.
     */
    const addToBag = useCallback(() => {
        if (!variant) return;

        // The server is the only place that decides whether the shop can
        // actually supply this size and quantity.
        router.post(
            url('/cart'),
            {
                variant: variant.id,
                quantity,
                with_box: withBox && variant.boxPrice != null,
            },
            {
                preserveScroll: true,
                onStart: () => setAdding(true),
                onFinish: () => setAdding(false),
            },
        );
    }, [quantity, url, variant, withBox]);

    const chooseBox = (next: boolean) => {
        setWithBox(next);

        const wanted = product.gallery.findIndex((image) =>
            next ? image.kind === 'box' : image.kind !== 'box',
        );

        if (wanted !== -1) {
            setImageIndex(wanted);
        }
    };

    return (
        <StorefrontLayout>
            <Head>
                <title>{product.seo.title}</title>
                {product.seo.description && (
                    <meta
                        name="description"
                        content={product.seo.description}
                    />
                )}
            </Head>

            {product.banner && <Banner src={product.banner} />}

            <section
                className={cn(
                    'relative overflow-hidden pb-20',
                    // The banner already carries the space the fixed header
                    // needs; without one the section has to make its own.
                    product.banner ? 'pt-14' : 'pt-28',
                )}
            >
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-20 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.04]" />

                <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                    <Link
                        href={url('/shop')}
                        className="inline-flex items-center gap-1.5 text-xs tracking-[0.16em] text-sand/55 uppercase transition-colors hover:text-gold"
                    >
                        <ChevronLeft className="size-4 rtl:rotate-180" />
                        {t('product.back')}
                    </Link>

                    <div className="mt-10 grid gap-14 lg:grid-cols-2 lg:gap-20">
                        <Gallery
                            product={product}
                            activeImage={activeImage}
                            index={imageIndex}
                            onSelect={setImageIndex}
                        />

                        <div>
                            {product.family && (
                                <Eyebrow>{product.family.name}</Eyebrow>
                            )}

                            <h1 className="mt-4 text-[clamp(2.1rem,4.6vw,3.3rem)] leading-tight font-light text-sand">
                                {product.name}
                            </h1>

                            {product.tagline && (
                                <p className="mt-3 font-display text-2xl text-champagne">
                                    {product.tagline}
                                </p>
                            )}

                            <div className="mt-6 flex flex-wrap items-center gap-2">
                                <Chip>{product.gender.label}</Chip>
                                {product.occasions.map((occasion) => (
                                    <Chip key={occasion.slug}>
                                        {occasion.name}
                                    </Chip>
                                ))}
                            </div>

                            {product.description && (
                                <p className="mt-8 text-[0.98rem] leading-[1.9] text-sand/70">
                                    {product.description}
                                </p>
                            )}

                            <div className="mt-10 h-px bg-gradient-to-r from-gold/40 to-transparent" />

                            <SizePicker
                                variants={product.variants}
                                selected={variant}
                                onSelect={(next) => {
                                    setVariant(next);
                                    setQuantity(1);

                                    if (next.boxPrice == null) {
                                        chooseBox(false);
                                    }
                                }}
                            />

                            <BoxPicker
                                variant={variant}
                                withBox={boxed}
                                onChoose={chooseBox}
                            />

                            <PriceBlock variant={variant} withBox={boxed} />

                            <BuyBar
                                ref={buyBarRef}
                                variant={variant}
                                quantity={quantity}
                                adding={adding}
                                onAdd={addToBag}
                                onQuantity={setQuantity}
                            />

                            {/* The question a product page leaves
                                unanswered: the bottle is in the bag, so
                                now what? Shown for a bag filled on an
                                earlier visit too, not only just now. */}
                            <BagNotice className="mt-6" />

                            <Assurances />
                        </div>
                    </div>
                </div>
            </section>

            {product.pyramid.length > 0 && <Pyramid product={product} />}
            {product.story && <Story story={product.story} />}

            {related.data.length > 0 && <RelatedRow products={related.data} />}

            {/* Room for the bar, so it never covers the footer. The bar
                grows a second row once the bag has something in it. */}
            <BuyBarSpacer />

            <StickyBuyBar
                product={product}
                variant={variant}
                withBox={boxed}
                adding={adding}
                onAdd={addToBag}
                watch={buyBarRef}
            />
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

function Gallery({
    product,
    activeImage,
    index,
    onSelect,
}: {
    product: ProductDetail;
    activeImage: ProductDetail['gallery'][number] | undefined;
    index: number;
    onSelect: (index: number) => void;
}) {
    const { t, locale } = useTranslations();
    const count = product.gallery.length;

    /**
     * Steps through the gallery, wrapping at both ends.
     *
     * `direction` is the reader's own — in Arabic the left arrow moves
     * forward, because the thumbnails below run the other way and an
     * arrow that disagreed with them would feel broken.
     */
    const step = (delta: number) => onSelect((index + delta + count) % count);

    const forward = locale.direction === 'rtl' ? -1 : 1;

    return (
        <div>
            <div
                className="group relative overflow-hidden rounded-sm border border-gold/15 bg-gradient-to-b from-[#0B1745] to-[#070F38]"
                // A gallery is a widget, and the arrow keys are how one
                // is read without a mouse. The thumbnails are buttons and
                // remain the route for anybody tabbing through.
                role={count > 1 ? 'group' : undefined}
                aria-label={count > 1 ? product.name : undefined}
                tabIndex={count > 1 ? 0 : undefined}
                onKeyDown={(event) => {
                    if (count < 2) return;

                    if (event.key === 'ArrowRight') {
                        event.preventDefault();
                        step(forward);
                    }

                    if (event.key === 'ArrowLeft') {
                        event.preventDefault();
                        step(-forward);
                    }
                }}
            >
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-10 bg-gold/10 blur-[110px]"
                />
                <div className="grid aspect-[4/5] place-items-center p-10">
                    {activeImage ? (
                        <img
                            // Keyed on the source so a switch between the
                            // bare bottle and the boxed one fades rather
                            // than swapping in place.
                            key={activeImage.full ?? activeImage.card}
                            src={activeImage.full ?? activeImage.card}
                            alt={product.name}
                            className="max-h-full w-auto animate-rise object-contain transition-transform duration-700 group-hover:scale-[1.04]"
                        />
                    ) : (
                        <PerfumeBottle className="max-h-full w-auto" />
                    )}
                </div>

                {count > 1 && (
                    <>
                        <GalleryArrow
                            side="start"
                            label={t('product.previous_image')}
                            onClick={() => step(-forward)}
                        />
                        <GalleryArrow
                            side="end"
                            label={t('product.next_image')}
                            onClick={() => step(forward)}
                        />
                        <p className="absolute start-1/2 bottom-4 -translate-x-1/2 rounded-full border border-gold/20 bg-midnight/70 px-3 py-1 text-[0.65rem] text-sand/60 tabular-nums rtl:translate-x-1/2">
                            {index + 1} / {count}
                        </p>
                    </>
                )}
            </div>

            {product.gallery.length > 1 && (
                <div className="mt-4 flex gap-3 overflow-x-auto pb-1">
                    {product.gallery.map((image, i) => (
                        <button
                            key={image.thumb}
                            type="button"
                            onClick={() => onSelect(i)}
                            aria-label={t('product.view_image', {
                                number: i + 1,
                            })}
                            aria-current={i === index}
                            className={cn(
                                'size-20 shrink-0 overflow-hidden rounded-sm border p-2 transition-colors',
                                i === index
                                    ? 'border-gold'
                                    : 'border-gold/15 hover:border-gold/45',
                            )}
                        >
                            <img
                                src={image.thumb}
                                alt=""
                                className="h-full w-full object-contain"
                            />
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}

/**
 * The client's campaign plate, above the fragrance.
 *
 * This is a composed poster, not a photograph: it carries its own
 * headline, a strapline and three captioned marks, all laid out inside
 * the 2:1 frame. So it is shown **whole** — `object-contain`, letterboxed
 * into midnight — rather than cropped to a band. An earlier pass had it
 * full-bleed under `object-cover`, which at a desktop width threw away
 * three fifths of its height: the headline went off the top and the
 * three marks off the bottom, leaving the middle strip of a layout
 * nobody had designed.
 *
 * `animate-pan` is deliberately absent for the same reason. That drift
 * was written for the home page's field photograph, where there is
 * nothing to read and a still frame looks flat; here it would scale and
 * slide the client's typography out of frame.
 *
 * Decorative: `aria-hidden` and an empty `alt`. The fragrance's name is
 * the `h1` directly beneath, and the plate's own words are English —
 * they must not be read aloud on the Arabic page.
 */
function Banner({ src }: { src: string }) {
    return (
        // A stable hook for the test. Keying it on a class instead
        // meant the guard quietly stopped guarding the moment the
        // treatment changed, which is exactly what happened once.
        <div data-banner="" className="relative isolate bg-midnight">
            <img
                src={src}
                alt=""
                aria-hidden="true"
                // Above the fold and the largest thing on screen, so it
                // is fetched ahead of the gallery rather than after it.
                fetchPriority="high"
                // The plate is 720px wide. Held to its own width on a
                // large screen it stays sharp; stretched to the viewport
                // it was upscaled near threefold and its headline went
                // soft, which on a luxury shop reads as a cheap print.
                className="mx-auto block h-auto w-full max-w-[56rem] object-contain"
            />

            {/* The page's own top edge, under the fixed header: the
                navigation is transparent until scrolled, and gold on the
                plate's pale gold headline is unreadable. */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 top-0 h-24 bg-gradient-to-b from-midnight to-transparent"
            />
        </div>
    );
}

function SizePicker({
    variants,
    selected,
    onSelect,
}: {
    variants: Variant[];
    selected: Variant | undefined;
    onSelect: (variant: Variant) => void;
}) {
    const { t } = useTranslations();

    if (variants.length === 0) return null;

    return (
        <fieldset className="mt-8">
            <legend className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                {t('product.size')}
            </legend>
            <div className="mt-4 flex flex-wrap gap-3">
                {variants.map((item) => (
                    <button
                        key={item.id}
                        type="button"
                        onClick={() => onSelect(item)}
                        disabled={!item.inStock}
                        aria-pressed={selected?.id === item.id}
                        className={cn(
                            'relative h-12 rounded-sm border px-6 text-sm transition-all duration-300',
                            selected?.id === item.id
                                ? 'border-gold bg-gold/10 text-gold'
                                : 'border-gold/25 text-sand/75 hover:border-gold/60',
                            !item.inStock &&
                                'cursor-not-allowed line-through opacity-35',
                        )}
                    >
                        {item.sizeLabel}
                    </button>
                ))}
            </div>
        </fieldset>
    );
}

/**
 * The bare bottle or the bottle in its presentation box.
 *
 * Both prices are on the page at once, side by side: the customer is
 * choosing between two prices, and hiding one behind a toggle would make
 * the more expensive one feel like a surprise at the bag.
 */
function BoxPicker({
    variant,
    withBox,
    onChoose,
}: {
    variant: Variant | undefined;
    withBox: boolean;
    onChoose: (withBox: boolean) => void;
}) {
    const { t } = useTranslations();

    // No box for this size — no empty choice.
    if (!variant?.boxPrice) return null;

    const options = [
        {
            boxed: false,
            icon: Package,
            label: t('product.bottle_only'),
            price: variant.price.formatted,
            note: null as string | null,
        },
        {
            boxed: true,
            icon: Gift,
            label: t('product.with_box'),
            price: variant.boxPrice.formatted,
            note: variant.boxSurcharge
                ? `+ ${variant.boxSurcharge.formatted}`
                : null,
        },
    ];

    return (
        <fieldset className="mt-8">
            <legend className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                {t('product.presentation')}
            </legend>
            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                {options.map(({ boxed, icon: Icon, label, price, note }) => (
                    <button
                        key={label}
                        type="button"
                        onClick={() => onChoose(boxed)}
                        aria-pressed={withBox === boxed}
                        className={cn(
                            'flex items-center gap-4 rounded-sm border p-4 text-start transition-all duration-300',
                            withBox === boxed
                                ? 'border-gold bg-gold/10'
                                : 'border-gold/25 hover:border-gold/60',
                        )}
                    >
                        <Icon
                            className={cn(
                                'size-5 shrink-0',
                                withBox === boxed
                                    ? 'text-gold'
                                    : 'text-gold/60',
                            )}
                            strokeWidth={1.3}
                        />
                        <span className="min-w-0">
                            <span className="block text-sm text-sand">
                                {label}
                            </span>
                            <span className="mt-1 block text-sm text-champagne">
                                {price}
                                {note && (
                                    <span className="ms-2 text-xs text-sand/45">
                                        {note}
                                    </span>
                                )}
                            </span>
                        </span>
                    </button>
                ))}
            </div>
        </fieldset>
    );
}

function PriceBlock({
    variant,
    withBox,
}: {
    variant: Variant | undefined;
    withBox: boolean;
}) {
    const { t } = useTranslations();

    if (!variant) return null;

    const price =
        withBox && variant.boxPrice ? variant.boxPrice : variant.price;

    return (
        <div className="mt-8 flex flex-wrap items-baseline gap-4">
            <span className="text-3xl font-light text-champagne">
                {price.formatted}
            </span>

            {variant.boxPrice && (
                <span className="text-sm text-sand/50">
                    {withBox
                        ? t('product.without_box_price', {
                              price: variant.price.formatted,
                          })
                        : t('product.with_box_price', {
                              price: variant.boxPrice.formatted,
                          })}
                </span>
            )}

            {/* The "was" price is the bare bottle's, so it is only
                honest beside the bare price. */}
            {!withBox && variant.compareAtPrice && (
                <span className="text-lg text-sand/40 line-through">
                    {variant.compareAtPrice.formatted}
                </span>
            )}

            {!withBox && variant.discountPercentage !== null && (
                <span className="rounded-sm bg-burgundy px-2.5 py-1 text-xs font-semibold text-sand">
                    {t('product.save_percent', {
                        percent: variant.discountPercentage,
                    })}
                </span>
            )}

            {variant.isLowStock && (
                <span className="text-xs tracking-[0.12em] text-gold uppercase">
                    {t('product.low_stock')}
                </span>
            )}
        </div>
    );
}

function BuyBar({
    ref,
    variant,
    quantity,
    adding,
    onAdd,
    onQuantity,
}: {
    ref: React.Ref<HTMLDivElement>;
    variant: Variant | undefined;
    quantity: number;
    adding: boolean;
    onAdd: () => void;
    onQuantity: (value: number) => void;
}) {
    const { t } = useTranslations();

    const soldOut = !variant || !variant.inStock;
    const disabled = soldOut || adding;

    return (
        <div ref={ref} className="mt-9 flex flex-wrap items-stretch gap-4">
            <div className="inline-flex items-center rounded-sm border border-gold/25">
                <QuantityButton
                    label={t('product.decrease')}
                    onClick={() => onQuantity(Math.max(1, quantity - 1))}
                    disabled={disabled || quantity <= 1}
                >
                    <Minus className="size-4" />
                </QuantityButton>
                <span className="w-12 text-center text-sm text-sand tabular-nums">
                    {quantity}
                </span>
                <QuantityButton
                    label={t('product.increase')}
                    onClick={() => onQuantity(Math.min(10, quantity + 1))}
                    disabled={disabled || quantity >= 10}
                >
                    <Plus className="size-4" />
                </QuantityButton>
            </div>

            <BrandButton
                onClick={onAdd}
                disabled={disabled}
                className="flex-1"
                // Sold out is a statement, not a disabled control: the
                // greyed-out treatment carries the shape of the gold
                // button and reads as something still waiting to be
                // pressed.
                variant={soldOut ? 'ghost' : 'gold'}
            >
                {soldOut
                    ? t('product.sold_out')
                    : adding
                      ? t('product.adding')
                      : t('product.add_to_bag')}
            </BrandButton>
        </div>
    );
}

function QuantityButton({
    children,
    label,
    onClick,
    disabled,
}: {
    children: React.ReactNode;
    label: string;
    onClick: () => void;
    disabled: boolean;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            onClick={onClick}
            disabled={disabled}
            className="grid size-12 place-items-center text-sand/70 transition-colors hover:text-gold disabled:cursor-not-allowed disabled:opacity-30"
        >
            {children}
        </button>
    );
}

function Assurances() {
    const { t } = useTranslations();

    const items = [
        { icon: Truck, text: t('product.assurance_delivery') },
        { icon: ShieldCheck, text: t('product.assurance_authentic') },
        { icon: Check, text: t('product.assurance_cod') },
    ];

    return (
        <ul className="mt-10 space-y-3 border-t border-gold/15 pt-8">
            {items.map(({ icon: Icon, text }) => (
                <li
                    key={text}
                    className="flex items-center gap-3 text-sm text-sand/60"
                >
                    <Icon
                        className="size-4 shrink-0 text-gold/80"
                        strokeWidth={1.4}
                    />
                    {text}
                </li>
            ))}
        </ul>
    );
}

function Chip({ children }: { children: React.ReactNode }) {
    return (
        <span className="rounded-full border border-gold/25 px-3.5 py-1 text-[0.68rem] tracking-[0.14em] text-sand/70 uppercase">
            {children}
        </span>
    );
}

/* ------------------------------------------------------------------ */

function Pyramid({ product }: { product: ProductDetail }) {
    const { t } = useTranslations();

    return (
        <section className="relative overflow-hidden py-24">
            <div
                aria-hidden="true"
                className="absolute inset-0 -z-10 bg-gradient-to-b from-midnight via-[#081138] to-midnight"
            />

            <div className="mx-auto max-w-5xl px-5 text-center sm:px-8">
                <Eyebrow>{t('product.pyramid_eyebrow')}</Eyebrow>
                <h2 className="mt-5 text-[clamp(1.8rem,3.6vw,2.6rem)] font-light text-sand">
                    {t('product.pyramid_title')}
                </h2>
                <div className="mt-6 flex justify-center">
                    <GoldDivider width="w-20" />
                </div>

                <ol className="mt-14 space-y-10">
                    {product.pyramid.map((tier, index) => (
                        <li
                            key={tier.layer}
                            className="relative mx-auto max-w-2xl"
                            // The tiers narrow as the scent settles, echoing
                            // the pyramid the industry draws.
                            style={{
                                width: `${100 - index * 12}%`,
                            }}
                        >
                            <div className="rounded-sm border border-gold/20 bg-midnight/40 px-5 py-7 sm:px-8">
                                <p className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                                    {tier.label}
                                </p>
                                <ul className="mt-6 flex flex-wrap items-start justify-center gap-x-4 gap-y-6 sm:gap-x-7">
                                    {tier.notes.map((note) => (
                                        <NoteMedallion
                                            key={note.slug}
                                            note={note}
                                        />
                                    ))}
                                </ul>
                            </div>
                        </li>
                    ))}
                </ol>
            </div>
        </section>
    );
}

/**
 * One raw material in the pyramid: its picture, its name underneath.
 *
 * The picture is decorative — `alt=""` — because the name is already
 * read out beside it, and a screen reader announcing "Damask Rose"
 * twice is worse than announcing it once.
 */
function NoteMedallion({ note }: { note: PyramidNote }) {
    return (
        <li className="group flex w-20 flex-col items-center gap-2.5 text-center sm:w-24">
            <span className="relative block size-20 overflow-hidden rounded-full border border-gold/25 bg-midnight/70 transition-colors duration-500 group-hover:border-gold/60 sm:size-24">
                {note.image === null ? (
                    // No photograph yet. A lettered medallion keeps the row
                    // even rather than leaving one hole in it, and staff can
                    // see at a glance which note is still missing a picture.
                    <span
                        aria-hidden="true"
                        className="flex size-full items-center justify-center font-display text-xl text-gold/60"
                    >
                        {Array.from(note.name)[0] ?? ''}
                    </span>
                ) : (
                    <img
                        src={note.image.thumb}
                        srcSet={`${note.image.thumb} 240w, ${note.image.card} 640w`}
                        sizes="(min-width: 640px) 6rem, 5rem"
                        alt=""
                        loading="lazy"
                        decoding="async"
                        className="size-full object-cover opacity-90 transition-transform duration-700 group-hover:scale-105"
                    />
                )}
            </span>
            <span className="text-[0.78rem] leading-snug text-sand/80 transition-colors group-hover:text-sand">
                {note.name}
            </span>
        </li>
    );
}

function Story({ story }: { story: string }) {
    const { t } = useTranslations();

    return (
        <section className="py-24">
            <div className="mx-auto max-w-3xl px-5 sm:px-8">
                <div className="text-center">
                    <Eyebrow>{t('product.story_eyebrow')}</Eyebrow>
                    <div className="mt-6 flex justify-center">
                        <GoldDivider width="w-16" />
                    </div>
                </div>
                <div
                    className="prose-qadi mt-10 text-[0.98rem] leading-[1.95] text-sand/70 [&_a]:text-gold [&_blockquote]:border-s-2 [&_blockquote]:border-gold/40 [&_blockquote]:ps-5 [&_blockquote]:text-champagne [&_h3]:mt-8 [&_h3]:mb-3 [&_h3]:text-xl [&_h3]:text-sand [&_li]:my-1 [&_ol]:my-4 [&_ol]:list-decimal [&_ol]:ps-6 [&_p]:my-4 [&_strong]:text-sand [&_ul]:my-4 [&_ul]:list-disc [&_ul]:ps-6"
                    // Authored by staff in the admin's rich-text editor,
                    // which sanitises on save.
                    dangerouslySetInnerHTML={{ __html: story }}
                />
            </div>
        </section>
    );
}

function RelatedRow({ products }: { products: ProductCardData[] }) {
    const { t } = useTranslations();

    return (
        <section className="border-t border-gold/10 py-24">
            <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                <header className="text-center">
                    <Eyebrow>{t('product.related_eyebrow')}</Eyebrow>
                    <div className="mt-6 flex justify-center">
                        <GoldDivider width="w-16" />
                    </div>
                </header>

                <div className="mt-12 grid gap-7 sm:grid-cols-2 lg:grid-cols-4">
                    {products.map((product) => (
                        <ProductCard key={product.slug} product={product} />
                    ))}
                </div>
            </div>
        </section>
    );
}

/* ------------------------------------------------------------------ */

/**
 * The price and the button, pinned to the bottom of a phone screen.
 *
 * On a phone the column is one long scroll — photograph, name, story,
 * sizes, box, price, button — and the pyramid, the story and four related
 * fragrances come after it. A customer reading to the end had to scroll
 * back up past all of it to buy anything.
 *
 * It appears only once the real buy bar has left the screen, so the page
 * never shows two ways to do the same thing at once.
 */
function StickyBuyBar({
    product,
    variant,
    withBox,
    adding,
    onAdd,
    watch,
}: {
    product: ProductDetail;
    variant: Variant | undefined;
    withBox: boolean;
    adding: boolean;
    onAdd: () => void;
    watch: React.RefObject<HTMLDivElement | null>;
}) {
    const { t } = useTranslations();
    const [show, setShow] = useState(false);
    const inBag = useCartCount();

    useEffect(() => {
        const node = watch.current;

        if (!node) return;

        const observer = new IntersectionObserver(
            ([entry]) => setShow(!entry.isIntersecting),
            { threshold: 0 },
        );

        observer.observe(node);

        return () => observer.disconnect();
    }, [watch]);

    if (!variant) return null;

    const price =
        withBox && variant.boxPrice ? variant.boxPrice : variant.price;
    const soldOut = !variant.inStock;

    return (
        <div
            className={cn(
                'fixed inset-x-0 bottom-0 z-40 lg:hidden',
                'border-t border-gold/20 bg-midnight/95 backdrop-blur-xl',
                'px-5 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]',
                'transition-transform duration-300',
                show ? 'translate-y-0' : 'translate-y-full',
            )}
            // Out of the tab order while it is off screen: the real buy
            // bar is the one that should be reachable.
            aria-hidden={!show}
        >
            {/* Two rows rather than three controls crammed into one: on
                a 360px screen a bag pill, a price and a gold button
                cannot share a line without the button shrinking below a
                thumb. */}
            {inBag > 0 && (
                <div className="-mx-5 mb-3 border-b border-gold/15 bg-gold/[0.06] px-5 pb-3">
                    <BagLine compact />
                </div>
            )}

            <div className="flex items-center gap-4">
                <div className="min-w-0 flex-1">
                    <p className="truncate text-xs text-sand/60">
                        {product.name}
                    </p>
                    <p className="text-lg font-light text-champagne">
                        {price.formatted}
                        <span className="ms-2 text-xs text-sand/45">
                            {variant.sizeLabel}
                        </span>
                    </p>
                </div>

                <BrandButton
                    onClick={onAdd}
                    disabled={soldOut || adding}
                    tabIndex={show ? undefined : -1}
                    size="md"
                    variant={soldOut ? 'ghost' : 'gold'}
                >
                    {soldOut
                        ? t('product.sold_out')
                        : adding
                          ? t('product.adding')
                          : t('product.add_to_bag')}
                </BrandButton>
            </div>
        </div>
    );
}

/**
 * The gap at the end of the page that the sticky bar sits over.
 *
 * It is a measurement, so it has to follow the bar: the bar is one row
 * tall with an empty bag and two with a full one, and a single fixed
 * height would either clip the footer or leave a band of nothing.
 */
function BuyBarSpacer() {
    const count = useCartCount();

    return (
        <div
            aria-hidden="true"
            className={cn('lg:hidden', count > 0 ? 'h-40' : 'h-24')}
        />
    );
}

/** One of the gallery's two arrows. Always reachable, never in the way. */
function GalleryArrow({
    side,
    label,
    onClick,
}: {
    side: 'start' | 'end';
    label: string;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-label={label}
            className={cn(
                'absolute top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full',
                'border border-gold/25 bg-midnight/70 text-sand/70 backdrop-blur-sm',
                'transition-all duration-300 hover:border-gold hover:text-gold',
                // Shown on a touch screen, which has no hover, and faded
                // in on a desktop so it does not sit over the bottle.
                'opacity-100 lg:opacity-0 lg:group-hover:opacity-100 lg:focus-visible:opacity-100',
                side === 'start' ? 'start-3' : 'end-3',
            )}
        >
            <ChevronLeft
                className={cn(
                    'size-5',
                    // The glyph points one way; the other arrow is the
                    // same glyph turned round, in both directions.
                    side === 'start'
                        ? 'rtl:rotate-180'
                        : 'rotate-180 rtl:rotate-0',
                )}
            />
        </button>
    );
}
