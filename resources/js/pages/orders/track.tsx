import { Head, useForm } from '@inertiajs/react';
import { Loader2, PackageSearch } from 'lucide-react';
import { BrandButton, BrandLink } from '@/components/storefront/button';
import { Field, inputClass } from '@/components/storefront/form';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { OrderSummary } from '@/types/catalog';

interface Props {
    orders: OrderSummary[];
}

/**
 * Finding an order again without an account.
 *
 * Two fields, one of which is optional, because the customer this page
 * exists for is the one who closed the tab on their confirmation link:
 * they have their phone number and nothing else. The form is the whole
 * page until a lookup succeeds, and then the list below it is what the
 * session has proved it may read — which is also what a refresh shows,
 * since the lookup redirects here rather than rendering its own result.
 */
export default function TrackOrder({ orders }: Props) {
    const { t, choice, url } = useTranslations();

    const { data, setData, post, processing, errors } = useForm({
        phone: '',
        number: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post(url('/orders/track'));
    };

    return (
        <StorefrontLayout>
            <Head title={t('order.track.title')} />

            <section className="relative overflow-hidden pt-36 pb-24">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-20 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.04]" />

                <div className="mx-auto max-w-[760px] px-5 sm:px-8">
                    <header className="text-center">
                        <Eyebrow>{t('order.track.eyebrow')}</Eyebrow>
                        <h1 className="mt-5 text-[clamp(1.9rem,4.2vw,2.9rem)] leading-tight font-light text-sand">
                            {t('order.track.heading')}
                        </h1>
                        <div className="mt-6 flex justify-center">
                            <GoldDivider width="w-20" />
                        </div>
                        <p className="mx-auto mt-7 max-w-lg text-[0.98rem] leading-[1.9] text-sand/70">
                            {t('order.track.intro')}
                        </p>
                    </header>

                    <form
                        onSubmit={submit}
                        className="mx-auto mt-14 max-w-md space-y-7 border-t border-gold/15 pt-12"
                    >
                        <Field
                            label={t('order.track.phone')}
                            hint={t('order.track.phone_hint')}
                            error={errors.phone}
                        >
                            <input
                                type="tel"
                                inputMode="tel"
                                dir="ltr"
                                placeholder="01012345678"
                                value={data.phone}
                                onChange={(e) =>
                                    setData('phone', e.target.value)
                                }
                                autoComplete="tel"
                                className={inputClass}
                            />
                        </Field>

                        <Field
                            label={t('order.track.number')}
                            hint={t('order.track.number_hint')}
                            error={errors.number}
                        >
                            <input
                                type="text"
                                dir="ltr"
                                placeholder="QD-10006"
                                value={data.number}
                                onChange={(e) =>
                                    setData('number', e.target.value)
                                }
                                className={inputClass}
                            />
                        </Field>

                        <BrandButton
                            type="submit"
                            size="block"
                            disabled={processing}
                            className={cn(processing && 'cursor-wait')}
                        >
                            {processing && (
                                <Loader2
                                    aria-hidden="true"
                                    className="me-3 size-4 animate-spin"
                                />
                            )}
                            {t(
                                processing
                                    ? 'order.track.searching'
                                    : 'order.track.submit',
                            )}
                        </BrandButton>

                        <p className="text-center text-xs text-sand/40">
                            {t('order.track.privacy_note')}
                        </p>
                    </form>

                    {orders.length > 0 && (
                        <div className="mt-16 border-t border-gold/15 pt-12">
                            <h2 className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                                {t('order.track.results')}
                            </h2>
                            <p className="mt-3 text-sm leading-[1.9] text-sand/55">
                                {t('order.track.results_hint')}
                            </p>

                            <ul className="mt-8 space-y-4">
                                {orders.map((order) => (
                                    <li
                                        key={order.number}
                                        className="flex flex-col gap-5 rounded-sm border border-gold/15 bg-midnight/40 p-6 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="min-w-0">
                                            <p className="flex items-center gap-2.5 text-sand">
                                                <PackageSearch
                                                    aria-hidden="true"
                                                    className="size-4 shrink-0 text-gold/70"
                                                />
                                                <span dir="ltr">
                                                    {order.number}
                                                </span>
                                            </p>
                                            <p className="mt-2 text-xs text-sand/45">
                                                {t('order.track.placed_on', {
                                                    date: order.placedOn,
                                                })}
                                                {' · '}
                                                {choice(
                                                    'order.track.items',
                                                    order.itemCount,
                                                )}
                                                {' · '}
                                                {order.total.formatted}
                                            </p>
                                            <p className="mt-2 text-xs tracking-[0.14em] text-gold/80 uppercase">
                                                {order.status.label}
                                                {' — '}
                                                {order.payment.statusLabel}
                                            </p>
                                        </div>

                                        <BrandLink
                                            href={url(
                                                `/orders/${order.number}`,
                                            )}
                                            variant="ghost"
                                            className="shrink-0"
                                        >
                                            {t('order.track.open')}
                                        </BrandLink>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            </section>
        </StorefrontLayout>
    );
}
