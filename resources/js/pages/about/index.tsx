import { Head, Link } from '@inertiajs/react';
import { QadiMark } from '@/components/brand/qadi-mark';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';

/*
 * The lists are keys, not sentences — the words live in
 * `lang/{ar,en}/storefront.php` like every other string the storefront
 * says. `t()` returns one line at a time, so an ordered array of keys is
 * how a list gets rendered; the footer's columns do the same.
 */
const missionPoints = [
    'ingredients',
    'lasting',
    'packaging',
    'service',
    'innovation',
];

const visionPoints = ['first_choice', 'timeless', 'recognised', 'confidence'];

const markNotes = ['circle', 'word', 'palette'];

/**
 * The house, from the client's brand book.
 *
 * The story is **not** repeated here: the home page already tells it, and
 * it is read from `home.story` so the two pages cannot drift into two
 * different accounts of the same business. What this page adds is what
 * the brand book has and the home page has no room for — the mission,
 * the vision, the thinking behind the motto, and the mark itself.
 */
export default function About() {
    const { t, url, locale } = useTranslations();

    // The motto is shown in both languages; this one is the other one,
    // and screen readers and the font stack both need it said plainly.
    const otherLocale = locale.current === 'ar' ? 'en' : 'ar';

    return (
        <StorefrontLayout>
            <Head title={t('about.title')} />

            {/* The motto, in both languages at once: it is the brand's
                own line, and the other language's version is a piece of
                the identity rather than a translation of the page. */}
            <section className="relative overflow-hidden pt-36 pb-20">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-20 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.04]" />

                <div className="mx-auto max-w-[46rem] px-5 text-center sm:px-8">
                    <Eyebrow>{t('about.eyebrow')}</Eyebrow>
                    <h1 className="mt-5 text-[clamp(2rem,4.6vw,3.1rem)] leading-tight font-light text-sand">
                        {t('about.heading')}
                    </h1>
                    <p
                        lang={otherLocale}
                        dir={otherLocale === 'ar' ? 'rtl' : 'ltr'}
                        className="mt-3 text-[clamp(1rem,2vw,1.3rem)] font-light text-gold/80"
                    >
                        {t('about.motto_other')}
                    </p>
                    <div className="mt-7 flex justify-center">
                        <GoldDivider width="w-20" />
                    </div>
                    <p className="mt-8 text-[1.05rem] leading-[1.95] text-sand/80">
                        {t('about.intro')}
                    </p>
                    <p className="mt-5 text-[0.98rem] leading-[1.95] text-sand/60">
                        {t('about.philosophy')}
                    </p>
                </div>
            </section>

            {/* The story, read from the home page's own strings. */}
            <section className="pb-24">
                <div className="mx-auto max-w-[62rem] px-5 sm:px-8">
                    <div className="grid gap-10 border-t border-gold/15 pt-14 md:grid-cols-[0.75fr_1.25fr] md:gap-16">
                        <div>
                            <Eyebrow>{t('home.story.eyebrow')}</Eyebrow>
                            <h2 className="mt-4 text-[clamp(1.5rem,3vw,2.1rem)] leading-tight font-light text-sand">
                                {t('home.story.title_lead')}{' '}
                                <span className="text-gold">
                                    {t('home.story.title_accent')}
                                </span>
                            </h2>
                        </div>

                        <div className="space-y-5 text-[0.98rem] leading-[1.95] text-sand/70">
                            <p>{t('home.story.one')}</p>
                            <p>{t('home.story.two')}</p>
                            <blockquote className="border-s-2 border-gold/50 ps-5 text-[1.05rem] text-sand/90 italic">
                                {t('home.story.pull')}
                            </blockquote>
                            <p>{t('home.story.three')}</p>
                        </div>
                    </div>
                </div>
            </section>

            {/* `id="mission"` is load-bearing: the footer links
                `/about#mission`, and has since the storefront was built. */}
            <section id="mission" className="scroll-mt-24 pb-24">
                <div className="mx-auto max-w-[62rem] px-5 sm:px-8">
                    <div className="grid gap-10 border-t border-gold/15 pt-14 md:grid-cols-2 md:gap-16">
                        <Pillar
                            eyebrow={t('about.mission.eyebrow')}
                            heading={t('about.mission.heading')}
                            intro={t('about.mission.intro')}
                            points={missionPoints.map((key) =>
                                t(`about.mission.${key}`),
                            )}
                        />
                        <Pillar
                            eyebrow={t('about.vision.eyebrow')}
                            heading={t('about.vision.heading')}
                            intro={t('about.vision.intro')}
                            points={visionPoints.map((key) =>
                                t(`about.vision.${key}`),
                            )}
                        />
                    </div>
                </div>
            </section>

            <section className="pb-24">
                <div className="mx-auto max-w-[62rem] px-5 sm:px-8">
                    <div className="border-t border-gold/15 pt-14 text-center">
                        <Eyebrow>{t('about.mark.eyebrow')}</Eyebrow>
                        <h2 className="mt-4 text-[clamp(1.5rem,3vw,2.1rem)] font-light text-sand">
                            {t('about.mark.heading')}
                        </h2>
                        <p className="mx-auto mt-5 max-w-xl text-[0.98rem] leading-[1.9] text-sand/65">
                            {t('about.mark.intro')}
                        </p>

                        {/* The mark itself, not a picture of it: the same
                            traced component the header carries. */}
                        <div className="mt-12 flex justify-center">
                            <QadiMark className="h-28" />
                        </div>

                        <dl className="mt-12 grid gap-10 text-start sm:grid-cols-3">
                            {markNotes.map((key) => (
                                <div key={key}>
                                    <dt className="text-[0.72rem] tracking-[0.26em] text-gold uppercase">
                                        {t(`about.mark.${key}_title`)}
                                    </dt>
                                    <dd className="mt-3 text-sm leading-[1.9] text-sand/65">
                                        {t(`about.mark.${key}_body`)}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </div>
            </section>

            <section className="pb-28">
                <div className="mx-auto max-w-[46rem] px-5 text-center sm:px-8">
                    <div className="border-t border-gold/10 pt-14">
                        <h2 className="text-[clamp(1.4rem,2.8vw,2rem)] font-light text-sand">
                            {t('about.cta.heading')}
                        </h2>
                        <p className="mt-4 text-[0.98rem] leading-[1.9] text-sand/60">
                            {t('about.cta.body')}
                        </p>

                        <div className="mt-9 flex flex-wrap items-center justify-center gap-4">
                            <Link
                                href={url('/shop')}
                                className="rounded-sm bg-[image:var(--gradient-gold)] px-10 py-4 text-xs tracking-[0.22em] text-midnight uppercase transition-transform duration-300 hover:-translate-y-0.5"
                            >
                                {t('about.cta.shop')}
                            </Link>
                            <Link
                                href={url('/contact')}
                                className="rounded-sm border border-gold/35 px-10 py-4 text-xs tracking-[0.22em] text-sand/80 uppercase transition-colors duration-300 hover:border-gold hover:text-gold"
                            >
                                {t('about.cta.contact')}
                            </Link>
                        </div>
                    </div>
                </div>
            </section>
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

function Pillar({
    eyebrow,
    heading,
    intro,
    points,
}: {
    eyebrow: string;
    heading: string;
    intro: string;
    points: string[];
}) {
    return (
        <article>
            <Eyebrow>{eyebrow}</Eyebrow>
            <h2 className="mt-4 text-[clamp(1.4rem,2.6vw,1.9rem)] leading-snug font-light text-sand">
                {heading}
            </h2>
            <p className="mt-5 text-[0.98rem] leading-[1.9] text-sand/70">
                {intro}
            </p>

            <ul className="mt-7 space-y-3.5">
                {points.map((point) => (
                    <li key={point} className="flex items-start gap-3">
                        {/* A lozenge rather than a bullet: the same mark the
                            gold dividers use, so the page keeps one vocabulary. */}
                        <span
                            aria-hidden="true"
                            className="mt-[0.55rem] size-1.5 shrink-0 rotate-45 bg-gold/70"
                        />
                        <span className="text-sm leading-[1.85] text-sand/65">
                            {point}
                        </span>
                    </li>
                ))}
            </ul>
        </article>
    );
}
