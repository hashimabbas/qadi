import { Head, Link, useForm } from '@inertiajs/react';
import { Loader2, Mail, MessageCircle, Phone } from 'lucide-react';
import {
    Field,
    fieldClass,
    Fieldset,
    inputClass,
} from '@/components/storefront/form';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import { BrandButton } from '@/components/storefront/button';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { ContactReach, ContactTopicOption } from '@/types/catalog';

interface Props {
    topics: ContactTopicOption[];
    consent: string;
    reach: ContactReach;
    prefill: { name: string; email: string };
}

/**
 * The contact page: the shop's own details on the left, a message form on
 * the right.
 *
 * The details column prints only what the client has filled in — a
 * telephone line that is still blank is left out rather than shown empty,
 * and if all three are blank the column says so in one sentence instead
 * of leaving a hole in the layout.
 */
export default function Contact({ topics, consent, reach, prefill }: Props) {
    const { t, url } = useTranslations();

    const { data, setData, post, processing, errors } = useForm({
        name: prefill.name,
        phone: '',
        email: prefill.email,
        topic: topics[0]?.value ?? 'other',
        message: '',
        accept_terms: false as boolean,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post(url('/contact'));
    };

    const hasReach = Boolean(reach.email || reach.phone || reach.whatsapp);

    return (
        <StorefrontLayout>
            <Head title={t('contact.title')} />

            <section className="relative overflow-hidden pt-36 pb-24">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-20 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.04]" />

                <div className="mx-auto max-w-[1100px] px-5 sm:px-8">
                    <header className="text-center">
                        <Eyebrow>{t('contact.eyebrow')}</Eyebrow>
                        <h1 className="mt-5 text-[clamp(1.9rem,4.2vw,2.9rem)] leading-tight font-light text-sand">
                            {t('contact.heading')}
                        </h1>
                        <div className="mt-6 flex justify-center">
                            <GoldDivider width="w-20" />
                        </div>
                        <p className="mx-auto mt-7 max-w-xl text-[0.98rem] leading-[1.9] text-sand/70">
                            {t('contact.intro')}
                        </p>
                    </header>

                    <div className="mt-16 grid gap-14 border-t border-gold/15 pt-14 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                        <aside>
                            <h2 className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                                {t('contact.reach_heading')}
                            </h2>

                            {hasReach ? (
                                <ul className="mt-6 space-y-5">
                                    {reach.email && (
                                        <ReachRow
                                            icon={<Mail className="size-4" />}
                                            label={t('contact.reach_email')}
                                        >
                                            <a
                                                href={`mailto:${reach.email}`}
                                                dir="ltr"
                                                className="text-sand transition-colors hover:text-gold"
                                            >
                                                {reach.email}
                                            </a>
                                        </ReachRow>
                                    )}

                                    {reach.phone && (
                                        <ReachRow
                                            icon={<Phone className="size-4" />}
                                            label={t('contact.reach_phone')}
                                        >
                                            <a
                                                href={`tel:${reach.phone}`}
                                                dir="ltr"
                                                className="text-sand transition-colors hover:text-gold"
                                            >
                                                {reach.phone}
                                            </a>
                                        </ReachRow>
                                    )}

                                    {reach.whatsapp && (
                                        <ReachRow
                                            icon={
                                                <MessageCircle className="size-4" />
                                            }
                                            label={t('contact.reach_whatsapp')}
                                        >
                                            <a
                                                href={reach.whatsapp}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-sand underline-offset-4 transition-colors hover:text-gold hover:underline"
                                            >
                                                {t(
                                                    'contact.reach_whatsapp_action',
                                                )}
                                            </a>
                                        </ReachRow>
                                    )}
                                </ul>
                            ) : (
                                <p className="mt-6 text-sm leading-[1.9] text-sand/55">
                                    {t('contact.reach_empty')}
                                </p>
                            )}

                            <p className="mt-10 border-t border-gold/10 pt-6 text-xs leading-relaxed text-sand/45">
                                {t('contact.hours')}
                            </p>
                        </aside>

                        <form onSubmit={submit} className="space-y-8">
                            <Fieldset legend={t('contact.form_heading')}>
                                <Field
                                    label={t('contact.topic')}
                                    error={errors.topic}
                                >
                                    <select
                                        value={data.topic}
                                        onChange={(e) =>
                                            setData('topic', e.target.value)
                                        }
                                        className={inputClass}
                                    >
                                        {topics.map((topic) => (
                                            <option
                                                key={topic.value}
                                                value={topic.value}
                                                className="bg-midnight"
                                            >
                                                {topic.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>

                                <Field
                                    label={t('contact.name')}
                                    error={errors.name}
                                >
                                    <input
                                        type="text"
                                        value={data.name}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                        autoComplete="name"
                                        className={inputClass}
                                    />
                                </Field>

                                <Field
                                    label={t('contact.phone')}
                                    hint={t('contact.phone_hint')}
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
                                    label={t('contact.email')}
                                    hint={t('contact.email_hint')}
                                    error={errors.email}
                                >
                                    <input
                                        type="email"
                                        dir="ltr"
                                        value={data.email}
                                        onChange={(e) =>
                                            setData('email', e.target.value)
                                        }
                                        autoComplete="email"
                                        className={inputClass}
                                    />
                                </Field>

                                <Field
                                    label={t('contact.message')}
                                    hint={t('contact.message_hint')}
                                    error={errors.message}
                                >
                                    <textarea
                                        rows={6}
                                        maxLength={2000}
                                        placeholder={t(
                                            'contact.message_placeholder',
                                        )}
                                        value={data.message}
                                        onChange={(e) =>
                                            setData('message', e.target.value)
                                        }
                                        className={cn(fieldClass, 'resize-y')}
                                    />
                                </Field>
                            </Fieldset>

                            <div>
                                <label className="flex items-start gap-3 text-sm leading-relaxed text-sand/70">
                                    <input
                                        type="checkbox"
                                        checked={data.accept_terms}
                                        onChange={(e) =>
                                            setData(
                                                'accept_terms',
                                                e.target.checked,
                                            )
                                        }
                                        className="mt-0.5 size-4 shrink-0 accent-gold"
                                    />
                                    <span>
                                        {consent}{' '}
                                        <Link
                                            href={url('/privacy')}
                                            className="text-gold underline-offset-4 hover:underline"
                                        >
                                            {t('footer.privacy')}
                                        </Link>
                                    </span>
                                </label>
                                {errors.accept_terms && (
                                    <p
                                        role="alert"
                                        className="mt-2 text-xs text-burgundy-light"
                                    >
                                        {errors.accept_terms}
                                    </p>
                                )}
                            </div>

                            <BrandButton
                                type="submit"
                                disabled={processing}
                                className={cn(
                                    'w-full sm:w-auto sm:px-14',
                                    processing && 'cursor-wait',
                                )}
                            >
                                {processing && (
                                    <Loader2
                                        aria-hidden="true"
                                        className="me-3 size-4 animate-spin"
                                    />
                                )}
                                {t(
                                    processing
                                        ? 'contact.sending'
                                        : 'contact.send',
                                )}
                            </BrandButton>

                            <p className="text-xs text-sand/40">
                                {t('contact.privacy_note')}
                            </p>
                        </form>
                    </div>
                </div>
            </section>
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

function ReachRow({
    icon,
    label,
    children,
}: {
    icon: React.ReactNode;
    label: string;
    children: React.ReactNode;
}) {
    return (
        <li className="flex items-start gap-4">
            <span className="mt-0.5 grid size-9 shrink-0 place-items-center rounded-full border border-gold/25 text-gold/80">
                {icon}
            </span>
            <span className="block">
                <span className="block text-xs tracking-[0.16em] text-sand/45 uppercase">
                    {label}
                </span>
                <span className="mt-1 block text-sm">{children}</span>
            </span>
        </li>
    );
}
