import { Head, Link } from '@inertiajs/react';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';

interface Props {
    document: 'privacy' | 'terms';
    title: string;
    intro: string;
    sections: { heading: string; body: string }[];
    updated: string;
    contact: { heading: string; body: string | null };
}

/**
 * One template for both legal pages.
 *
 * They are long prose read once, so the page is built for reading: one
 * column at a comfortable measure, generous leading, and no ornament
 * competing with the text. The body is plain text from the server —
 * paragraphs are split on blank lines rather than carrying HTML, so
 * nothing in a policy can ever inject markup.
 */
export default function LegalShow({
    document,
    title,
    intro,
    sections,
    updated,
    contact,
}: Props) {
    const { t, url } = useTranslations();

    const other = document === 'privacy' ? 'terms' : 'privacy';

    return (
        <StorefrontLayout>
            <Head title={title} />

            <section className="relative overflow-hidden pt-36 pb-10">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-10 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.04]" />

                <div className="mx-auto max-w-[46rem] px-5 text-center sm:px-8">
                    <Eyebrow>{t('footer.service')}</Eyebrow>
                    <h1 className="mt-5 text-[clamp(1.9rem,4.2vw,2.9rem)] leading-tight font-light text-sand">
                        {title}
                    </h1>
                    <div className="mt-6 flex justify-center">
                        <GoldDivider width="w-20" />
                    </div>
                    <p className="mt-7 text-[0.98rem] leading-[1.9] text-sand/70">
                        {intro}
                    </p>
                    <p className="mt-5 text-xs tracking-[0.16em] text-sand/40 uppercase">
                        {updated}
                    </p>
                </div>
            </section>

            <section className="pb-28">
                <div className="mx-auto max-w-[46rem] px-5 sm:px-8">
                    <div className="space-y-12 border-t border-gold/15 pt-12">
                        {sections.map((section) => (
                            <article key={section.heading}>
                                <h2 className="text-[0.72rem] tracking-[0.26em] text-gold uppercase">
                                    {section.heading}
                                </h2>
                                <div className="mt-4 space-y-4 text-[0.98rem] leading-[1.95] text-sand/70">
                                    {section.body
                                        .split('\n\n')
                                        .map((paragraph, index) => (
                                            <p key={index}>{paragraph}</p>
                                        ))}
                                </div>
                            </article>
                        ))}

                        {contact.body && (
                            <article>
                                <h2 className="text-[0.72rem] tracking-[0.26em] text-gold uppercase">
                                    {contact.heading}
                                </h2>
                                <p className="mt-4 text-[0.98rem] leading-[1.95] text-sand/70">
                                    {contact.body}
                                </p>
                            </article>
                        )}
                    </div>

                    <div className="mt-16 flex flex-wrap justify-center gap-8 border-t border-gold/10 pt-10">
                        <Link
                            href={url(`/${other}`)}
                            className="text-xs tracking-[0.18em] text-gold uppercase underline-offset-4 hover:underline"
                        >
                            {t(`footer.${other}`)}
                        </Link>
                        <Link
                            href={url('/shop')}
                            className="text-xs tracking-[0.18em] text-sand/50 uppercase underline-offset-4 hover:text-gold hover:underline"
                        >
                            {t('cart.continue')}
                        </Link>
                    </div>
                </div>
            </section>
        </StorefrontLayout>
    );
}
