import { Head, Link, router } from '@inertiajs/react';
import {
    Check,
    ChevronLeft,
    Minus,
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
    const [variant, setVariant] = useState<Variant | undefined>(
        () => product.variants.find((v) => v.isDefault) ?? product.variants[0],
    );
    const [quantity, setQuantity] = useState(1);
    const [imageIndex, setImageIndex] = useState(0);

    const activeImage = product.gallery[imageIndex];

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
                        href="/shop"
                        className="inline-flex items-center gap-1.5 text-xs tracking-[0.16em] text-sand/55 uppercase transition-colors hover:text-gold"
                    >
                        <ChevronLeft className="size-4 rtl:rotate-180" />
                        The Collection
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
                                }}
                            />

                            <PriceBlock variant={variant} />

                            <BuyBar
                                variant={variant}
                                quantity={quantity}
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
                            aria-label={`View image ${i + 1}`}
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
    if (variants.length === 0) return null;

    return (
        <fieldset className="mt-8">
            <legend className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                Size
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

function PriceBlock({ variant }: { variant: Variant | undefined }) {
    if (!variant) return null;

    return (
        <div className="mt-8 flex flex-wrap items-baseline gap-4">
            <span className="text-3xl font-light text-champagne">
                {variant.price.formatted}
            </span>

            {variant.compareAtPrice && (
                <span className="text-lg text-sand/40 line-through">
                    {variant.compareAtPrice.formatted}
                </span>
            )}

            {variant.discountPercentage !== null && (
                <span className="rounded-sm bg-burgundy px-2.5 py-1 text-xs font-semibold text-sand">
                    Save {variant.discountPercentage}%
                </span>
            )}

            {variant.isLowStock && (
                <span className="text-xs tracking-[0.12em] text-gold uppercase">
                    Only a few left
                </span>
            )}
        </div>
    );
}

function BuyBar({
    variant,
    quantity,
    onQuantity,
}: {
    variant: Variant | undefined;
    quantity: number;
    onQuantity: (value: number) => void;
}) {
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
            '/cart',
            { variant: variant.id, quantity },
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
                    label="Decrease quantity"
                    onClick={() => onQuantity(Math.max(1, quantity - 1))}
                    disabled={disabled || quantity <= 1}
                >
                    <Minus className="size-4" />
                </QuantityButton>
                <span className="w-12 text-center text-sm text-sand tabular-nums">
                    {quantity}
                </span>
                <QuantityButton
                    label="Increase quantity"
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
                {soldOut ? 'Sold out' : adding ? 'Adding…' : 'Add to bag'}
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
    const items = [
        { icon: Truck, text: 'Delivered across Egypt in 2–4 days' },
        { icon: ShieldCheck, text: 'Authentic, sealed and guaranteed' },
        { icon: Check, text: 'Cash on delivery available' },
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
    return (
        <section className="relative overflow-hidden py-24">
            <div
                aria-hidden="true"
                className="absolute inset-0 -z-10 bg-gradient-to-b from-midnight via-[#081138] to-midnight"
            />

            <div className="mx-auto max-w-5xl px-5 text-center sm:px-8">
                <Eyebrow>The Composition</Eyebrow>
                <h2 className="mt-5 text-[clamp(1.8rem,3.6vw,2.6rem)] font-light text-sand">
                    How it unfolds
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
    return (
        <section className="py-24">
            <div className="mx-auto max-w-3xl px-5 sm:px-8">
                <div className="text-center">
                    <Eyebrow>Its Story</Eyebrow>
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
    return (
        <section className="border-t border-gold/10 py-24">
            <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                <header className="text-center">
                    <Eyebrow>You may also like</Eyebrow>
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
