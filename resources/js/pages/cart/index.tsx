import { Head, Link, router } from '@inertiajs/react';
import { Minus, Plus, ShoppingBag, Trash2, TriangleAlert } from 'lucide-react';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import StorefrontLayout from '@/layouts/storefront-layout';
import { cn } from '@/lib/utils';
import type { Cart, CartLine, GovernorateOption } from '@/types/catalog';

interface Props {
    cart: Cart;
    governorates: GovernorateOption[];
}

export default function CartPage({ cart, governorates }: Props) {
    return (
        <StorefrontLayout>
            <Head title="Your Bag" />

            <section className="relative overflow-hidden pt-36 pb-12">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-10 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.05]" />

                <div className="mx-auto max-w-[1400px] px-5 text-center sm:px-8">
                    <Eyebrow>Your Bag</Eyebrow>
                    <h1 className="mt-5 text-[clamp(2rem,4.6vw,3.2rem)] leading-tight font-light text-sand">
                        {cart.isEmpty
                            ? 'Nothing chosen yet'
                            : `${cart.totalQuantity} ${cart.totalQuantity === 1 ? 'bottle' : 'bottles'}`}
                    </h1>
                    <div className="mt-6 flex justify-center">
                        <GoldDivider width="w-20" />
                    </div>
                </div>
            </section>

            <section className="pb-28">
                <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                    {cart.isEmpty ? (
                        <EmptyBag />
                    ) : (
                        <div className="grid gap-10 lg:grid-cols-[1fr_22rem]">
                            <div>
                                <ul className="divide-y divide-gold/10 border-y border-gold/15">
                                    {cart.items.map((line) => (
                                        <Line
                                            key={line.id}
                                            line={line}
                                            maxPerLine={cart.maxPerLine}
                                        />
                                    ))}
                                </ul>

                                <div className="mt-6 flex justify-between">
                                    <Link
                                        href="/shop"
                                        className="text-xs tracking-[0.16em] text-gold uppercase underline-offset-4 hover:underline"
                                    >
                                        Continue shopping
                                    </Link>

                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.delete('/cart', {
                                                preserveScroll: true,
                                            })
                                        }
                                        className="text-xs tracking-[0.16em] text-sand/45 uppercase underline-offset-4 hover:text-burgundy-light hover:underline"
                                    >
                                        Empty bag
                                    </button>
                                </div>
                            </div>

                            <Summary cart={cart} governorates={governorates} />
                        </div>
                    )}
                </div>
            </section>
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

function Line({ line, maxPerLine }: { line: CartLine; maxPerLine: number }) {
    const ceiling = Math.min(maxPerLine, line.availableQuantity ?? maxPerLine);

    const setQuantity = (quantity: number) =>
        router.patch(
            `/cart/items/${line.id}`,
            { quantity },
            { preserveScroll: true },
        );

    return (
        <li className="flex gap-5 py-7">
            <Link
                href={`/products/${line.product.slug}`}
                className="grid size-24 shrink-0 place-items-center rounded-sm border border-gold/15 bg-midnight/50 p-2"
            >
                {line.product.image ? (
                    <img
                        src={line.product.image}
                        alt=""
                        className="h-full w-full object-contain"
                    />
                ) : (
                    <ShoppingBag
                        className="size-7 text-gold/40"
                        strokeWidth={1}
                    />
                )}
            </Link>

            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <Link
                            href={`/products/${line.product.slug}`}
                            className="text-lg text-sand transition-colors hover:text-gold"
                        >
                            {line.product.name}
                        </Link>
                        <p className="mt-1 text-sm text-sand/50">
                            {line.variant.sizeLabel} ·{' '}
                            {line.variant.price.formatted}
                        </p>
                    </div>

                    <p className="font-medium text-champagne">
                        {line.lineTotal.formatted}
                    </p>
                </div>

                {!line.isFullyAvailable && (
                    <p className="mt-3 inline-flex items-center gap-2 text-xs text-burgundy-light">
                        <TriangleAlert className="size-3.5" />
                        Only {line.availableQuantity} left in stock
                    </p>
                )}

                <div className="mt-4 flex items-center gap-4">
                    <div className="inline-flex items-center rounded-sm border border-gold/20">
                        <StepButton
                            label="Decrease quantity"
                            onClick={() => setQuantity(line.quantity - 1)}
                        >
                            <Minus className="size-3.5" />
                        </StepButton>
                        <span className="w-10 text-center text-sm text-sand tabular-nums">
                            {line.quantity}
                        </span>
                        <StepButton
                            label="Increase quantity"
                            disabled={line.quantity >= ceiling}
                            onClick={() => setQuantity(line.quantity + 1)}
                        >
                            <Plus className="size-3.5" />
                        </StepButton>
                    </div>

                    <button
                        type="button"
                        onClick={() =>
                            router.delete(`/cart/items/${line.id}`, {
                                preserveScroll: true,
                            })
                        }
                        aria-label={`Remove ${line.product.name}`}
                        className="text-sand/40 transition-colors hover:text-burgundy-light"
                    >
                        <Trash2 className="size-4" />
                    </button>
                </div>
            </div>
        </li>
    );
}

function StepButton({
    children,
    label,
    onClick,
    disabled,
}: {
    children: React.ReactNode;
    label: string;
    onClick: () => void;
    disabled?: boolean;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            onClick={onClick}
            disabled={disabled}
            className="grid size-10 place-items-center text-sand/70 transition-colors hover:text-gold disabled:cursor-not-allowed disabled:opacity-30"
        >
            {children}
        </button>
    );
}

/* ------------------------------------------------------------------ */

function Summary({
    cart,
    governorates,
}: {
    cart: Cart;
    governorates: GovernorateOption[];
}) {
    // The select is controlled by the server's answer, not by local
    // state: choosing a governorate changes the shipping total, so the
    // page must show what the server actually stored.
    const choose = (code: string) =>
        router.put(
            '/cart/governorate',
            { governorate: code },
            { preserveScroll: true },
        );

    return (
        <aside className="h-fit rounded-sm border border-gold/20 bg-gradient-to-b from-[#0B1745] to-[#070F38] p-7 lg:sticky lg:top-28">
            <h2 className="text-[0.7rem] tracking-[0.26em] text-gold uppercase">
                Order summary
            </h2>

            <div className="mt-7">
                <label
                    htmlFor="governorate"
                    className="text-xs tracking-[0.14em] text-sand/60 uppercase"
                >
                    Deliver to
                </label>
                <select
                    id="governorate"
                    value={cart.governorate?.code ?? ''}
                    onChange={(event) => choose(event.target.value)}
                    className="mt-2 h-11 w-full rounded-sm border border-gold/20 bg-midnight/60 px-3 text-sm text-sand outline-none focus:border-gold"
                >
                    <option value="" className="bg-midnight">
                        Choose your governorate
                    </option>
                    {governorates.map((governorate) => (
                        <option
                            key={governorate.code}
                            value={governorate.code}
                            className="bg-midnight"
                        >
                            {governorate.name} — {governorate.fee}
                        </option>
                    ))}
                </select>

                {cart.governorate && (
                    <p className="mt-2 text-xs text-sand/45">
                        Arrives in {cart.governorate.deliveryWindow}
                    </p>
                )}
            </div>

            <dl className="mt-7 space-y-3 border-t border-gold/10 pt-6 text-sm">
                <Row label="Subtotal" value={cart.totals.subtotal.formatted} />
                <Row
                    label="Delivery"
                    value={
                        cart.totals.shipping?.formatted ?? 'Select governorate'
                    }
                    muted={!cart.totals.shipping}
                />
            </dl>

            <div className="mt-6 flex items-baseline justify-between border-t border-gold/20 pt-6">
                <span className="text-xs tracking-[0.2em] text-sand/70 uppercase">
                    Total
                </span>
                <span className="text-2xl font-light text-champagne">
                    {cart.totals.total.formatted}
                </span>
            </div>

            <button
                type="button"
                disabled
                title="Checkout opens once payment is connected"
                className="mt-7 h-13 w-full cursor-not-allowed rounded-sm border border-sand/20 text-[0.78rem] font-semibold tracking-[0.2em] text-sand/35 uppercase"
            >
                Checkout
            </button>

            <p className="mt-3 text-center text-xs text-sand/40">
                Cash on delivery available across Egypt
            </p>
        </aside>
    );
}

function Row({
    label,
    value,
    muted,
}: {
    label: string;
    value: string;
    muted?: boolean;
}) {
    return (
        <div className="flex items-baseline justify-between">
            <dt className="text-sand/60">{label}</dt>
            <dd className={cn(muted ? 'text-sand/35' : 'text-sand')}>
                {value}
            </dd>
        </div>
    );
}

function EmptyBag() {
    return (
        <div className="rounded-sm border border-gold/15 py-24 text-center">
            <ShoppingBag
                className="mx-auto size-10 text-gold/40"
                strokeWidth={1}
            />
            <p className="mt-6 font-display text-3xl text-champagne">
                Your bag is empty
            </p>
            <p className="mx-auto mt-4 max-w-sm text-sm text-sand/55">
                Every bottle tells a story. Find the one that tells yours.
            </p>
            <Link
                href="/shop"
                className="mt-8 inline-flex h-12 items-center rounded-sm bg-[image:var(--gradient-gold)] px-8 text-xs font-semibold tracking-[0.18em] text-midnight uppercase"
            >
                Browse the collection
            </Link>
        </div>
    );
}
