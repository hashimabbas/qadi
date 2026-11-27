import { Head, Link } from '@inertiajs/react';
import {
    ChevronDown,
    Droplet,
    Gem,
    Infinity as InfinityIcon,
    Key,
    Sparkles,
} from 'lucide-react';
import { QadiWordmark } from '@/components/brand/qadi-mark';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
    LightShaft,
} from '@/components/storefront/ornaments';
import { ProductCard } from '@/components/storefront/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { ProductCard as ProductCardData } from '@/types/catalog';

interface Props {
    featured: { data: ProductCardData[] };
}

export default function Welcome({ featured }: Props) {
    const { t } = useTranslations();

    return (
        <StorefrontLayout>
            <Head title={t('home.title')} />
            <Hero />
            <Story />
            <Collection products={featured.data} />
            <Pillars />
            <Newsletter />
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

const traits = [
    { icon: Gem, key: 'refined' },
    { icon: Droplet, key: 'elegant' },
    { icon: InfinityIcon, key: 'timeless' },
];

function Hero() {
    const { t, url } = useTranslations();

    return (
        <section className="relative isolate flex min-h-[44rem] items-center overflow-hidden lg:min-h-[100svh]">
            {/* The client's campaign photograph, pre-blurred and darkened at
                build time: it is only 720px wide, so a sharp copy stretched
                full-bleed would show — this one reads as atmosphere instead. */}
            <img
                src="/images/hero-field.jpg"
                alt=""
                aria-hidden="true"
                fetchPriority="high"
                className="absolute inset-0 -z-30 size-full animate-pan object-cover opacity-80"
            />
            <div
                aria-hidden="true"
                className="absolute inset-0 -z-20 bg-[image:var(--gradient-field)] opacity-60 mix-blend-multiply"
            />
            {/* Copy sits on the start edge, so the field is dropped to near
                black there and left open on the other side for the plate. */}
            <div
                aria-hidden="true"
                className="absolute inset-0 -z-20 bg-gradient-to-r from-midnight via-midnight/75 to-transparent rtl:bg-gradient-to-l"
            />
            <div
                aria-hidden="true"
                className="absolute inset-x-0 top-0 -z-20 h-40 bg-gradient-to-b from-midnight/90 to-transparent"
            />
            <LatticeBackdrop className="-z-10 opacity-[0.035]" />
            <LightShaft className="-top-40 right-[14%] -z-10 h-[120%] w-[55rem] rotate-12" />

            <div className="mx-auto grid w-full max-w-[1400px] items-center gap-14 px-5 pt-32 pb-24 sm:px-8 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16 lg:pt-24 lg:pb-28">
                <div className="text-center lg:text-start">
                    <Eyebrow className="animate-rise">
                        {t('home.eyebrow')}
                    </Eyebrow>

                    <h1 className="mt-7 animate-rise [animation-delay:90ms]">
                        <span className="sr-only">
                            QADI — {t('home.title')}
                        </span>
                        <QadiWordmark className="mx-auto h-[clamp(3rem,9vw,6.5rem)] lg:mx-0" />
                        <span className="mt-5 block font-display text-[clamp(1.6rem,3.6vw,2.9rem)] leading-tight text-champagne">
                            {t('home.title')}
                        </span>
                    </h1>

                    <div className="mt-8 flex animate-rise justify-center [animation-delay:180ms] lg:justify-start">
                        <GoldDivider width="w-24" />
                    </div>

                    {/* The line the client set under the logotype in the
                        campaign image — kept word for word. */}
                    <p className="mt-7 animate-rise text-[0.72rem] tracking-[0.34em] text-sand/60 uppercase [animation-delay:220ms]">
                        {t('home.tagline')}
                    </p>

                    <p className="mx-auto mt-6 max-w-lg animate-rise text-base leading-relaxed text-sand/70 [animation-delay:260ms] lg:mx-0">
                        {t('home.intro')}
                    </p>

                    <div className="mt-10 flex animate-rise flex-wrap justify-center gap-4 [animation-delay:320ms] lg:justify-start">
                        <GoldButton href={url('/collection')}>
                            {t('home.discover')}
                        </GoldButton>
                        <GhostButton href={url('/about')}>
                            {t('home.our_story')}
                        </GhostButton>
                    </div>

                    <ul className="mt-12 flex animate-rise flex-wrap justify-center gap-x-10 gap-y-6 [animation-delay:400ms] lg:justify-start">
                        {traits.map(({ icon: Icon, key }) => (
                            <li
                                key={key}
                                className="flex flex-col items-center gap-3"
                            >
                                <span className="grid size-11 place-items-center rounded-full border border-gold/35 bg-midnight/40">
                                    <Icon
                                        className="size-4 text-gold"
                                        strokeWidth={1.2}
                                        aria-hidden="true"
                                    />
                                </span>
                                <span className="text-[0.62rem] tracking-[0.3em] text-sand/55 uppercase">
                                    {t(`home.traits.${key}`)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>

                {/* The same photograph, uncropped of its baked-in headline and
                    shown at close to its native size, so the bottles stay
                    sharp. The frame is the brand book's gold bracket. */}
                <figure className="relative mx-auto w-full max-w-[26rem] animate-rise [animation-delay:220ms] lg:max-w-[30rem]">
                    <div
                        aria-hidden="true"
                        className="absolute inset-0 -z-10 translate-y-8 scale-90 rounded-full bg-gold/15 blur-[110px]"
                    />
                    <div
                        aria-hidden="true"
                        className="absolute -inset-3 rounded-[1.75rem] border border-gold/25 sm:-inset-5"
                    />
                    <div className="relative animate-float overflow-hidden rounded-[1.25rem] border border-gold/40 shadow-[0_50px_90px_-40px_rgba(0,0,0,0.95)]">
                        <img
                            src="/images/hero-bottles.jpg"
                            alt={t('home.bottle_alt')}
                            width={420}
                            height={360}
                            fetchPriority="high"
                            className="h-auto w-full"
                        />
                        <div
                            aria-hidden="true"
                            className="absolute inset-0 bg-gradient-to-t from-midnight/55 via-transparent to-transparent"
                        />
                    </div>
                </figure>
            </div>

            <a
                href="#story"
                className="absolute inset-x-0 bottom-8 mx-auto hidden w-max flex-col items-center gap-2 text-[0.6rem] tracking-[0.32em] text-sand/45 uppercase transition-colors hover:text-gold lg:flex"
            >
                {t('home.scroll')}
                <ChevronDown
                    className="size-4 animate-float"
                    aria-hidden="true"
                />
            </a>

            <div
                aria-hidden="true"
                className="absolute inset-x-0 bottom-0 -z-10 h-32 bg-gradient-to-b from-transparent to-midnight"
            />
        </section>
    );
}

/* ------------------------------------------------------------------ */

function Story() {
    const { t } = useTranslations();

    return (
        <section id="story" className="relative py-28 sm:py-36">
            <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                <div className="grid gap-14 lg:grid-cols-[0.8fr_1.2fr] lg:gap-24">
                    <div>
                        <Eyebrow>{t('home.story.eyebrow')}</Eyebrow>
                        <h2 className="mt-5 text-[clamp(2rem,4vw,3.1rem)] leading-[1.1] font-light text-sand">
                            {t('home.story.title_lead')}
                            <br />
                            <span className="text-gold">
                                {t('home.story.title_accent')}
                            </span>
                        </h2>
                        <GoldDivider className="mt-8" width="w-16" />
                    </div>

                    <GoldFramedPanel>
                        <div className="space-y-6 text-[0.98rem] leading-[1.9] text-sand/75">
                            <p>{t('home.story.one')}</p>
                            <p>{t('home.story.two')}</p>
                            <p className="font-display text-2xl text-champagne">
                                {t('home.story.pull')}
                            </p>
                            <p>{t('home.story.three')}</p>
                        </div>
                    </GoldFramedPanel>
                </div>
            </div>
        </section>
    );
}

/* ------------------------------------------------------------------ */

function Collection({ products }: { products: ProductCardData[] }) {
    const { t, url } = useTranslations();

    // Nothing is featured yet (a fresh catalogue, or the flag is off on
    // every product) — the section would be an empty frame, so drop it.
    if (products.length === 0) {
        return null;
    }

    return (
        <section
            id="collection"
            className="relative overflow-hidden py-28 sm:py-36"
        >
            <div
                aria-hidden="true"
                className="absolute inset-0 -z-10 bg-gradient-to-b from-midnight via-[#081138] to-midnight"
            />

            <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                <header className="text-center">
                    <Eyebrow>{t('home.collection.eyebrow')}</Eyebrow>
                    <h2 className="mt-5 text-[clamp(2rem,4.4vw,3.4rem)] leading-tight font-light text-sand">
                        {t('home.collection.title_lead')}{' '}
                        <span className="font-display text-champagne">
                            {t('home.collection.title_accent')}
                        </span>
                    </h2>
                    <div className="mt-7 flex justify-center">
                        <GoldDivider width="w-28" />
                    </div>
                </header>

                <div className="mt-16 grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
                    {products.map((product) => (
                        <ProductCard key={product.slug} product={product} />
                    ))}
                </div>

                <div className="mt-14 flex justify-center">
                    <GhostButton href={url('/shop')}>
                        {t('home.collection.explore')}
                    </GhostButton>
                </div>
            </div>
        </section>
    );
}

/* ------------------------------------------------------------------ */

const pillars = [
    { icon: Gem, key: 'discovery' },
    { icon: Key, key: 'bespoke' },
    { icon: Sparkles, key: 'gift' },
];

function Pillars() {
    const { t } = useTranslations();

    return (
        <section className="relative py-28 sm:py-32">
            <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                <div className="grid gap-12 sm:grid-cols-3">
                    {pillars.map(({ icon: Icon, key }) => (
                        <div key={key} className="group text-center">
                            <div className="mx-auto grid size-24 place-items-center rounded-full border border-gold/35 transition-all duration-500 group-hover:border-gold group-hover:shadow-[0_0_38px_-8px_rgba(197,143,71,0.5)]">
                                <Icon
                                    className="size-8 text-gold"
                                    strokeWidth={1.1}
                                />
                            </div>
                            <h3 className="mt-7 text-lg tracking-[0.12em] text-sand uppercase">
                                {t(`home.pillars.${key}_title`)}
                            </h3>
                            <p className="mx-auto mt-4 max-w-xs text-sm leading-relaxed text-sand/60">
                                {t(`home.pillars.${key}_body`)}
                            </p>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}

/* ------------------------------------------------------------------ */

function Newsletter() {
    const { t } = useTranslations();

    return (
        <section className="relative overflow-hidden py-24">
            <div
                aria-hidden="true"
                className="absolute inset-0 -z-10 bg-[image:var(--gradient-field)] opacity-70"
            />
            <LatticeBackdrop className="-z-10 opacity-[0.05]" />

            <div className="mx-auto max-w-2xl px-5 text-center sm:px-8">
                <Eyebrow>{t('home.newsletter.eyebrow')}</Eyebrow>
                <h2 className="mt-5 text-[clamp(1.6rem,3.2vw,2.4rem)] leading-tight font-light text-sand">
                    {t('home.newsletter.title')}
                </h2>
                <form
                    className="mt-9 flex flex-col gap-3 sm:flex-row"
                    onSubmit={(event) => event.preventDefault()}
                >
                    <label className="sr-only" htmlFor="newsletter-email">
                        {t('home.newsletter.email')}
                    </label>
                    <input
                        id="newsletter-email"
                        type="email"
                        required
                        placeholder={t('home.newsletter.placeholder')}
                        className={cn(
                            'h-12 flex-1 rounded-sm border border-gold/25 bg-midnight/60 px-4',
                            'text-sand placeholder:text-sand/35',
                            'transition-colors outline-none focus:border-gold',
                        )}
                    />
                    <button
                        type="submit"
                        className="h-12 rounded-sm bg-[image:var(--gradient-gold)] px-8 text-[0.78rem] font-semibold tracking-[0.2em] text-midnight uppercase transition-opacity hover:opacity-90"
                    >
                        {t('home.newsletter.subscribe')}
                    </button>
                </form>
                <p className="mt-4 text-xs text-sand/40">
                    {t('home.newsletter.note')}
                </p>
            </div>
        </section>
    );
}

/* ------------------------------------------------------------------ */

function GoldButton({
    href,
    children,
}: {
    href: string;
    children: React.ReactNode;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'group relative inline-flex h-13 items-center justify-center overflow-hidden',
                'rounded-sm bg-[image:var(--gradient-gold)] px-9',
                'text-[0.78rem] font-semibold tracking-[0.2em] text-midnight uppercase',
                'transition-transform duration-300 hover:-translate-y-0.5',
                'shadow-[0_18px_40px_-18px_rgba(197,143,71,0.7)]',
            )}
        >
            <span
                aria-hidden="true"
                className="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/35 to-transparent transition-transform duration-700 group-hover:translate-x-full"
            />
            {children}
        </Link>
    );
}

function GhostButton({
    href,
    children,
}: {
    href: string;
    children: React.ReactNode;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'inline-flex h-13 items-center justify-center rounded-sm px-9',
                'border border-gold/45 text-[0.78rem] tracking-[0.2em] text-champagne uppercase',
                'transition-all duration-300 hover:border-gold hover:bg-gold/10',
            )}
        >
            {children}
        </Link>
    );
}

function GoldFramedPanel({ children }: { children: React.ReactNode }) {
    return (
        <div className="relative">
            {/* The brand book's signature bracket: a rounded gold frame that
                runs off the right edge of the plate. */}
            <div
                aria-hidden="true"
                className="absolute inset-y-0 start-0 -end-8 rounded-s-3xl border-s border-t border-b border-gold/45"
            />
            <div className="relative py-10 ps-10 pe-4 sm:ps-14">{children}</div>
        </div>
    );
}
