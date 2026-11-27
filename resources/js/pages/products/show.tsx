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
import { useState } from 'react';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import { PerfumeBottle } from '@/components/storefront/perfume-bottle';
import { ProductCard } from '@/components/storefront/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type {
    ProductCard as ProductCardData,
    ProductDetail,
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

    const activeImage = product.gallery[imageIndex];

    // Sizes are priced separately, so one size may be sold boxed while
    // another is not. Switching to a size with no box drops the choice
    // rather than carrying a selection the customer cannot buy.
    const boxed = withBox && variant?.boxPrice != null;

    /**
     * Shows the picture of what is actually being bought. Falls back to
     * leaving the gallery alone when that picture was never uploaded —
     * both box slots are optional.
     */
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

            <section className="relative overflow-hidden pt-28 pb-20">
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
                                variant={variant}
                                quantity={quantity}
                                withBox={boxed}
                                onQuantity={setQuantity}
                            />

                            <Assurances />
                        </div>
                    </div>
                </div>
            </section>

            {product.pyramid.length > 0 && <Pyramid product={product} />}
            {product.story && <Story story={product.story} />}

            {related.data.length > 0 && <RelatedRow products={related.data} />}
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
    const { t } = useTranslations();

    return (
        <div>
            <div className="relative overflow-hidden rounded-sm border border-gold/15 bg-gradient-to-b from-[#0B1745] to-[#070F38]">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-10 bg-gold/10 blur-[110px]"
                />
                <div className="grid aspect-[4/5] place-items-center p-10">
                    {activeImage ? (
                        <img
                            src={activeImage.full ?? activeImage.card}
                            alt={product.name}
                            className="max-h-full w-auto object-contain"
                        />
                    ) : (
                        <PerfumeBottle className="max-h-full w-auto" />
                    )}
                </div>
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
    variant,
    quantity,
    withBox,
    onQuantity,
}: {
    variant: Variant | undefined;
    quantity: number;
    withBox: boolean;
    onQuantity: (value: number) => void;
}) {
    const { t, url } = useTranslations();
    // Tracked here rather than through useForm: the request is sent with
    // `router.post`, whose progress a separate useForm instance would not
    // reflect — the button would never show that it is working.
    const [adding, setAdding] = useState(false);

    const soldOut = !variant || !variant.inStock;
    const disabled = soldOut || adding;

    const addToBag = () => {
        if (!variant) return;

        // The server is the only place that decides whether the shop can
        // actually supply this size and quantity.
        router.post(
            url('/cart'),
            { variant: variant.id, quantity, with_box: withBox },
            {
                preserveScroll: true,
                onStart: () => setAdding(true),
                onFinish: () => setAdding(false),
            },
        );
    };

    return (
        <div className="mt-9 flex flex-wrap items-stretch gap-4">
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

            <button
                type="button"
                onClick={addToBag}
                disabled={disabled}
                className={cn(
                    'group relative h-13 flex-1 overflow-hidden rounded-sm px-10',
                    'text-[0.78rem] font-semibold tracking-[0.2em] uppercase',
                    disabled
                        ? 'cursor-not-allowed border border-sand/20 text-sand/35'
                        : 'bg-[image:var(--gradient-gold)] text-midnight shadow-[0_18px_40px_-18px_rgba(197,143,71,0.7)]',
                )}
            >
                {!disabled && (
                    <span
                        aria-hidden="true"
                        className="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/35 to-transparent transition-transform duration-700 group-hover:translate-x-full"
                    />
                )}
                {soldOut
                    ? t('product.sold_out')
                    : adding
                      ? t('product.adding')
                      : t('product.add_to_bag')}
            </button>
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
                            <div className="rounded-sm border border-gold/20 bg-midnight/40 px-8 py-7">
                                <p className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                                    {tier.label}
                                </p>
                                <p className="mt-3 text-lg text-sand/85">
                                    {tier.notes.join(' · ')}
                                </p>
                            </div>
                        </li>
                    ))}
                </ol>
            </div>
        </section>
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
