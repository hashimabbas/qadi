import { Head, Link, useForm } from '@inertiajs/react';
import { Check, Copy, MessageCircle, Package, Truck } from 'lucide-react';
import { useState } from 'react';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import { OrderSteps } from '@/components/storefront/order-steps';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Order } from '@/types/catalog';

interface Props {
    order: Order;
    justPlaced: boolean;
}

export default function OrderShow({ order, justPlaced }: Props) {
    const { t, url } = useTranslations();
    const transfer = order.transfer;
    const awaitingTransfer =
        transfer !== undefined && order.payment.status !== 'paid';

    return (
        <StorefrontLayout>
            <Head title={order.number} />

            <section className="relative overflow-hidden pt-28 pb-24">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-20 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.04]" />

                <div className="mx-auto max-w-[900px] px-5 sm:px-8">
                    <header className="text-center">
                        <Eyebrow>
                            {t(
                                justPlaced
                                    ? 'order.thank_you'
                                    : 'order.your_order',
                            )}
                        </Eyebrow>
                        <h1 className="mt-4 text-[clamp(1.9rem,4vw,2.8rem)] font-light text-sand">
                            {order.number}
                        </h1>
                        <p className="mt-3 text-sm text-sand/55">
                            {order.status.label} · {order.payment.methodLabel} ·{' '}
                            {order.payment.statusLabel}
                        </p>
                        <div className="mt-6 flex justify-center">
                            <GoldDivider width="w-20" />
                        </div>

                        {/* The third step, struck through. A progress
                            indicator that stops at two never tells the
                            customer they finished. */}
                        <div className="mt-8 flex justify-center">
                            <OrderSteps current={3} />
                        </div>
                        {/* Most buyers give no email, so this page is the
                            only copy of the order they will ever have. */}
                        <p className="mt-6 text-sm text-sand/50">
                            {t('order.keep_page', {
                                phone: order.customer.phone,
                            })}
                        </p>
                    </header>

                    {awaitingTransfer && transfer && (
                        <TransferPanel order={order} transfer={transfer} />
                    )}

                    <div className="mt-12 grid gap-10 sm:grid-cols-2">
                        <Panel title={t('order.delivering_to')} icon={Truck}>
                            <p className="text-sand">{order.customer.name}</p>
                            <p className="mt-1 text-sm text-sand/60">
                                {order.delivery.street}
                            </p>
                            <p className="text-sm text-sand/60">
                                {order.delivery.city},{' '}
                                {order.delivery.governorate}
                            </p>
                            <p className="mt-3 text-xs tracking-[0.12em] text-gold uppercase">
                                {order.delivery.window}
                            </p>
                            {order.delivery.notes && (
                                <p className="mt-3 text-sm text-sand/50">
                                    “{order.delivery.notes}”
                                </p>
                            )}
                        </Panel>

                        <Panel
                            title={t('order.what_you_ordered')}
                            icon={Package}
                        >
                            <ul className="space-y-4">
                                {order.items.map((item, index) => (
                                    <li
                                        key={`${item.name}-${index}`}
                                        className="flex justify-between gap-4 text-sm"
                                    >
                                        <span className="min-w-0 text-sand/80">
                                            {item.name}
                                            <span className="block text-xs text-sand/45">
                                                {item.sizeLabel}
                                                {item.withBox &&
                                                    item.boxLabel &&
                                                    ` · ${item.boxLabel}`}
                                                {` · × ${item.quantity}`}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-champagne">
                                            {item.lineTotal.formatted}
                                        </span>
                                    </li>
                                ))}
                            </ul>

                            <dl className="mt-6 space-y-2 border-t border-gold/15 pt-5 text-sm">
                                <Row
                                    label={t('order.subtotal')}
                                    value={order.totals.subtotal.formatted}
                                />
                                <Row
                                    label={t('order.delivery')}
                                    value={order.totals.shipping.formatted}
                                />
                                <Row
                                    label={t('order.total')}
                                    value={order.totals.total.formatted}
                                    strong
                                />
                            </dl>
                        </Panel>
                    </div>

                    <div className="mt-12 text-center">
                        <Link
                            href={url('/shop')}
                            className="text-xs tracking-[0.2em] text-sand/55 uppercase transition-colors hover:text-gold"
                        >
                            {t('order.continue')}
                        </Link>
                    </div>
                </div>
            </section>
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

/**
 * The bank transfer panel.
 *
 * The WhatsApp link is written by the server with the order number in
 * it — that number is the only thing tying the chat back to this order,
 * so the buyer never has to remember it. WhatsApp cannot carry the
 * picture for them; they attach it in the chat.
 */
function TransferPanel({
    order,
    transfer,
}: {
    order: Order;
    transfer: NonNullable<Order['transfer']>;
}) {
    const { t, url } = useTranslations();
    const { post, processing } = useForm({});
    const sent = order.payment.status === 'awaiting_review';

    return (
        <div className="mt-12 rounded-sm border border-gold/35 bg-midnight/50 p-7 sm:p-9">
            <h2 className="text-xs tracking-[0.24em] text-gold uppercase">
                Bank transfer
            </h2>

            <p className="mt-4 text-sm leading-relaxed text-sand/75">
                Transfer{' '}
                <strong className="text-champagne">
                    {order.totals.total.formatted}
                </strong>{' '}
                to the account below, then send the notice from your banking app
                — or the counter receipt — on WhatsApp. Your order is held until
                we confirm it.
            </p>

            <dl className="mt-6 grid gap-3 sm:grid-cols-2">
                <CopyRow
                    label={t('order.transfer.bank')}
                    value={transfer.bank.name}
                />
                <CopyRow
                    label={t('order.transfer.account_name')}
                    value={transfer.bank.accountName}
                />
                <CopyRow
                    label={t('order.transfer.account_number')}
                    value={transfer.bank.accountNumber}
                />
                {transfer.bank.iban && (
                    <CopyRow
                        label={t('order.transfer.iban')}
                        value={transfer.bank.iban}
                    />
                )}
            </dl>

            {transfer.whatsappUrl ? (
                <a
                    href={transfer.whatsappUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={() => {
                        // Records a claim, nothing more: a human still
                        // decides whether the money arrived.
                        if (!sent) {
                            post(url(`/orders/${order.number}/transfer`), {
                                preserveScroll: true,
                            });
                        }
                    }}
                    className={cn(
                        'mt-7 flex h-13 w-full items-center justify-center gap-3 rounded-sm',
                        'bg-[image:var(--gradient-gold)] text-[0.78rem] font-semibold tracking-[0.2em] text-midnight uppercase',
                        'transition-transform duration-300 hover:-translate-y-0.5',
                        processing && 'opacity-80',
                    )}
                >
                    <MessageCircle className="size-4" />
                    {t('order.transfer.send')}
                </a>
            ) : (
                <p className="mt-7 text-sm text-sand/50">
                    {t('order.transfer.no_number')}
                </p>
            )}

            <p className="mt-4 text-xs text-burgundy-light">
                {t('order.transfer.warning')}
            </p>

            {sent && (
                <p className="mt-5 flex items-center gap-2 text-sm text-gold">
                    <Check className="size-4" />
                    {t('order.transfer.received')}
                </p>
            )}
        </div>
    );
}

function CopyRow({ label, value }: { label: string; value: string }) {
    const { t } = useTranslations();
    const [copied, setCopied] = useState(false);

    if (!value) return null;

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1600);
        } catch {
            // A browser that refuses the clipboard is not an error the
            // buyer can act on — the number is on screen to be read.
        }
    };

    return (
        <div className="flex items-center justify-between gap-3 rounded-sm border border-gold/15 px-4 py-3">
            <span className="min-w-0">
                <span className="block text-[0.62rem] tracking-[0.2em] text-sand/45 uppercase">
                    {label}
                </span>
                <span className="block truncate text-sm text-sand" dir="ltr">
                    {value}
                </span>
            </span>
            <button
                type="button"
                onClick={copy}
                aria-label={t('order.transfer.copy', { field: label })}
                className="shrink-0 text-sand/45 transition-colors hover:text-gold"
            >
                {copied ? (
                    <Check className="size-4 text-gold" />
                ) : (
                    <Copy className="size-4" />
                )}
            </button>
        </div>
    );
}

function Panel({
    title,
    icon: Icon,
    children,
}: {
    title: string;
    icon: typeof Truck;
    children: React.ReactNode;
}) {
    return (
        <section className="rounded-sm border border-gold/20 bg-midnight/40 p-7">
            <h2 className="flex items-center gap-2 text-xs tracking-[0.24em] text-gold uppercase">
                <Icon className="size-4" strokeWidth={1.4} />
                {title}
            </h2>
            <div className="mt-5">{children}</div>
        </section>
    );
}

function Row({
    label,
    value,
    strong,
}: {
    label: string;
    value: string;
    strong?: boolean;
}) {
    return (
        <div className="flex items-baseline justify-between gap-4">
            <dt className="text-sand/55">{label}</dt>
            <dd className={strong ? 'text-lg text-champagne' : 'text-sand'}>
                {value}
            </dd>
        </div>
    );
}
