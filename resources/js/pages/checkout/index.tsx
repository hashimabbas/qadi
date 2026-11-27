import { Head, Link, useForm } from '@inertiajs/react';
import { Banknote, ChevronLeft, Landmark, ShieldCheck } from 'lucide-react';
import { useMemo } from 'react';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type {
    Cart,
    GovernorateOption,
    PaymentMethodOption,
} from '@/types/catalog';

interface Props {
    cart: Cart;
    governorates: GovernorateOption[];
    paymentMethods: PaymentMethodOption[];
    consent: string;
    transferHelp: { title: string; help: string; warning: string };
}

/** Icons by method value, so a method the server did not send is simply absent. */
const methodIcons: Record<string, typeof Banknote> = {
    cash_on_delivery: Banknote,
    bank_transfer: Landmark,
};

export default function Checkout({
    cart,
    governorates,
    paymentMethods,
    consent,
    transferHelp,
}: Props) {
    const { t, url } = useTranslations();

    const { data, setData, post, processing, errors } = useForm({
        customer_name: '',
        customer_phone: '',
        customer_email: '',
        governorate: cart.governorate?.code ?? '',
        city: '',
        street: '',
        notes: '',
        payment_method: paymentMethods[0]?.value ?? 'cash_on_delivery',
        accept_terms: false as boolean,
    });

    // The bag's shipping line only knows the governorate already chosen
    // in the cart; picking another one here has to move the total too.
    const shipping = useMemo(
        () => governorates.find((item) => item.code === data.governorate),
        [governorates, data.governorate],
    );

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post(url('/checkout'));
    };

    return (
        <StorefrontLayout>
            <Head title={t('checkout.title')} />

            <section className="relative overflow-hidden pt-28 pb-24">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-20 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.04]" />

                <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
                    <Link
                        href={url('/cart')}
                        className="inline-flex items-center gap-1.5 text-xs tracking-[0.16em] text-sand/55 uppercase transition-colors hover:text-gold"
                    >
                        <ChevronLeft className="size-4 rtl:rotate-180" />
                        {t('checkout.back')}
                    </Link>

                    <header className="mt-8 text-center">
                        <Eyebrow>{t('checkout.eyebrow')}</Eyebrow>
                        <h1 className="mt-4 text-[clamp(1.9rem,4vw,2.8rem)] font-light text-sand">
                            {t('checkout.heading')}
                        </h1>
                        <div className="mt-6 flex justify-center">
                            <GoldDivider width="w-20" />
                        </div>
                    </header>

                    <form
                        onSubmit={submit}
                        className="mt-14 grid gap-12 lg:grid-cols-[1.25fr_0.75fr] lg:gap-16"
                    >
                        <div className="space-y-10">
                            <Fieldset legend={t('checkout.your_details')}>
                                <Field
                                    label={t('checkout.name')}
                                    error={errors.customer_name}
                                >
                                    <input
                                        type="text"
                                        value={data.customer_name}
                                        onChange={(e) =>
                                            setData(
                                                'customer_name',
                                                e.target.value,
                                            )
                                        }
                                        autoComplete="name"
                                        className={inputClass}
                                    />
                                </Field>

                                <Field
                                    label={t('checkout.phone')}
                                    hint={t('checkout.phone_hint')}
                                    error={errors.customer_phone}
                                >
                                    <input
                                        type="tel"
                                        inputMode="tel"
                                        dir="ltr"
                                        placeholder="01012345678"
                                        value={data.customer_phone}
                                        onChange={(e) =>
                                            setData(
                                                'customer_phone',
                                                e.target.value,
                                            )
                                        }
                                        autoComplete="tel"
                                        className={inputClass}
                                    />
                                </Field>

                                <Field
                                    label={t('checkout.email')}
                                    hint={t('checkout.email_hint')}
                                    error={errors.customer_email}
                                >
                                    <input
                                        type="email"
                                        dir="ltr"
                                        value={data.customer_email}
                                        onChange={(e) =>
                                            setData(
                                                'customer_email',
                                                e.target.value,
                                            )
                                        }
                                        autoComplete="email"
                                        className={inputClass}
                                    />
                                </Field>
                            </Fieldset>

                            <Fieldset legend={t('checkout.address')}>
                                <Field
                                    label={t('checkout.governorate')}
                                    error={errors.governorate}
                                >
                                    <select
                                        value={data.governorate}
                                        onChange={(e) =>
                                            setData(
                                                'governorate',
                                                e.target.value,
                                            )
                                        }
                                        className={cn(inputClass, 'pe-10')}
                                    >
                                        <option value="">
                                            {t('checkout.choose_governorate')}
                                        </option>
                                        {governorates.map((item) => (
                                            <option
                                                key={item.code}
                                                value={item.code}
                                                className="bg-midnight"
                                            >
                                                {item.name} — {item.fee}
                                            </option>
                                        ))}
                                    </select>
                                </Field>

                                <Field
                                    label={t('checkout.city')}
                                    error={errors.city}
                                >
                                    <input
                                        type="text"
                                        value={data.city}
                                        onChange={(e) =>
                                            setData('city', e.target.value)
                                        }
                                        className={inputClass}
                                    />
                                </Field>

                                <Field
                                    label={t('checkout.street')}
                                    error={errors.street}
                                >
                                    <input
                                        type="text"
                                        value={data.street}
                                        onChange={(e) =>
                                            setData('street', e.target.value)
                                        }
                                        autoComplete="street-address"
                                        className={inputClass}
                                    />
                                </Field>

                                <Field
                                    label={t('checkout.notes')}
                                    hint={t('checkout.notes_hint')}
                                    error={errors.notes}
                                >
                                    <textarea
                                        rows={3}
                                        value={data.notes}
                                        onChange={(e) =>
                                            setData('notes', e.target.value)
                                        }
                                        className={cn(
                                            inputClass,
                                            'h-auto py-3',
                                        )}
                                    />
                                </Field>
                            </Fieldset>

                            <Fieldset legend={t('checkout.payment')}>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {paymentMethods.map((method) => {
                                        const Icon =
                                            methodIcons[method.value] ??
                                            Banknote;
                                        const active =
                                            data.payment_method ===
                                            method.value;

                                        return (
                                            <button
                                                key={method.value}
                                                type="button"
                                                onClick={() =>
                                                    setData(
                                                        'payment_method',
                                                        method.value,
                                                    )
                                                }
                                                aria-pressed={active}
                                                className={cn(
                                                    'flex items-center gap-3 rounded-sm border p-4 text-start transition-all duration-300',
                                                    active
                                                        ? 'border-gold bg-gold/10 text-sand'
                                                        : 'border-gold/25 text-sand/75 hover:border-gold/60',
                                                )}
                                            >
                                                <Icon
                                                    className={cn(
                                                        'size-5 shrink-0',
                                                        active
                                                            ? 'text-gold'
                                                            : 'text-gold/60',
                                                    )}
                                                    strokeWidth={1.3}
                                                />
                                                <span className="text-sm">
                                                    {method.label}
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>

                                {/* The transfer is explained before the
                                    order exists, so nobody pays first and
                                    reads the instructions afterwards. */}
                                {data.payment_method === 'bank_transfer' && (
                                    <div className="mt-4 rounded-sm border border-gold/20 bg-midnight/40 p-5">
                                        <p className="text-sm text-sand/75">
                                            {transferHelp.help}
                                        </p>
                                        <p className="mt-3 text-xs text-burgundy-light">
                                            {transferHelp.warning}
                                        </p>
                                    </div>
                                )}
                            </Fieldset>

                            <div>
                                <label className="flex cursor-pointer items-start gap-3 text-sm leading-relaxed text-sand/65">
                                    <input
                                        type="checkbox"
                                        checked={data.accept_terms}
                                        onChange={(e) =>
                                            setData(
                                                'accept_terms',
                                                e.target.checked,
                                            )
                                        }
                                        className="mt-1 size-4 shrink-0 accent-[color:var(--color-gold)]"
                                    />
                                    <span>{consent}</span>
                                </label>
                                {errors.accept_terms && (
                                    <p className="mt-2 text-xs text-burgundy-light">
                                        {errors.accept_terms}
                                    </p>
                                )}

                                {/* The two pages the sentence above is
                                    asking them to agree to. Separate
                                    links rather than anchors inside the
                                    sentence: the sentence is translated
                                    prose and a translator must be free
                                    to reorder it. */}
                                <p className="mt-3 flex flex-wrap gap-x-6 gap-y-2 ps-7 text-xs">
                                    <Link
                                        href={url('/privacy')}
                                        className="text-gold/80 underline-offset-4 hover:text-gold hover:underline"
                                    >
                                        {t('footer.privacy')}
                                    </Link>
                                    <Link
                                        href={url('/terms')}
                                        className="text-gold/80 underline-offset-4 hover:text-gold hover:underline"
                                    >
                                        {t('footer.terms')}
                                    </Link>
                                </p>
                            </div>
                        </div>

                        <aside className="h-fit rounded-sm border border-gold/20 bg-midnight/50 p-7 lg:sticky lg:top-28">
                            <h2 className="text-xs tracking-[0.24em] text-gold uppercase">
                                {t('checkout.summary')}
                            </h2>

                            <ul className="mt-6 space-y-4 border-b border-gold/15 pb-6">
                                {cart.items.map((line) => (
                                    <li
                                        key={line.id}
                                        className="flex justify-between gap-4 text-sm"
                                    >
                                        <span className="min-w-0 text-sand/75">
                                            {line.product.name}
                                            <span className="block text-xs text-sand/45">
                                                {line.variant.sizeLabel}
                                                {line.withBox &&
                                                    line.boxLabel &&
                                                    ` · ${line.boxLabel}`}
                                                {` · × ${line.quantity}`}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-champagne">
                                            {line.lineTotal.formatted}
                                        </span>
                                    </li>
                                ))}
                            </ul>

                            <dl className="mt-6 space-y-3 text-sm">
                                <Row
                                    label={t('checkout.subtotal')}
                                    value={cart.totals.subtotal.formatted}
                                />
                                <Row
                                    label={t('checkout.delivery')}
                                    value={
                                        shipping?.fee ??
                                        t('checkout.choose_governorate')
                                    }
                                    muted={!shipping}
                                />
                                {shipping && (
                                    <Row
                                        label={t('checkout.arrives')}
                                        value={shipping.deliveryWindow}
                                        muted
                                    />
                                )}
                            </dl>

                            <button
                                type="submit"
                                disabled={processing}
                                className={cn(
                                    'mt-7 h-13 w-full rounded-sm text-[0.78rem] font-semibold tracking-[0.2em] uppercase transition-transform duration-300',
                                    processing
                                        ? 'cursor-wait border border-sand/20 text-sand/40'
                                        : 'bg-[image:var(--gradient-gold)] text-midnight hover:-translate-y-0.5',
                                )}
                            >
                                {t(
                                    processing
                                        ? 'checkout.placing'
                                        : 'checkout.place',
                                )}
                            </button>

                            <p className="mt-4 flex items-center justify-center gap-2 text-xs text-sand/40">
                                <ShieldCheck className="size-3.5 text-gold/70" />
                                {t('checkout.no_account')}
                            </p>
                        </aside>
                    </form>
                </div>
            </section>
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

const inputClass = cn(
    'h-12 w-full rounded-sm border border-gold/25 bg-midnight/60 px-4',
    'text-sand placeholder:text-sand/30',
    'transition-colors outline-none focus:border-gold',
);

function Fieldset({
    legend,
    children,
}: {
    legend: string;
    children: React.ReactNode;
}) {
    return (
        <fieldset>
            <legend className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                {legend}
            </legend>
            <div className="mt-5 space-y-5">{children}</div>
        </fieldset>
    );
}

function Field({
    label,
    hint,
    error,
    children,
}: {
    label: string;
    hint?: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <label className="block">
            <span className="mb-2 flex items-baseline justify-between gap-3">
                <span className="text-sm text-sand/80">{label}</span>
                {hint && <span className="text-xs text-sand/40">{hint}</span>}
            </span>
            {children}
            {error && (
                <span className="mt-2 block text-xs text-burgundy-light">
                    {error}
                </span>
            )}
        </label>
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
        <div className="flex items-baseline justify-between gap-4">
            <dt className="text-sand/55">{label}</dt>
            <dd className={muted ? 'text-sand/45' : 'text-sand'}>{value}</dd>
        </div>
    );
}
