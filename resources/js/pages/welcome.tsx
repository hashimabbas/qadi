import { Head, Link } from '@inertiajs/react';
import { Gem, Key, Sparkles } from 'lucide-react';
import { QadiWordmark } from '@/components/brand/qadi-mark';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
    LightShaft,
} from '@/components/storefront/ornaments';
import { PerfumeBottle } from '@/components/storefront/perfume-bottle';
import { ProductCard } from '@/components/storefront/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import { cn } from '@/lib/utils';
import type { ProductCard as ProductCardData } from '@/types/catalog';

interface Props {
    featured: { data: ProductCardData[] };
}

export default function Welcome({ featured }: Props) {
    return (
        <StorefrontLayout>
            <Head title="The Art of Fragrance" />
            <Hero />
            <Story />
            <Collection products={featured.data} />
            <Pillars />
            <Newsletter />
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

function Hero() {
    return (
        <section className="relative isolate flex min-h-[46rem] items-center overflow-hidden lg:min-h-screen">
            {/* Deep navy field, lit from above */}
            <div
                aria-hidden="true"
                className="absolute inset-0 -z-20 bg-[image:var(--gradient-field)]"
            />
            <LatticeBackdrop className="-z-10 opacity-[0.045]" />
            <LightShaft className="-top-40 right-[12%] -z-10 h-[120%] w-[55rem] rotate-12" />
            <div
                aria-hidden="true"
                className="absolute start-[-10%] -bottom-40 -z-10 size-[42rem] rounded-full bg-royal/25 blur-[140px]"
            />

            <div className="mx-auto grid w-full max-w-[1400px] items-center gap-10 px-5 pt-28 pb-20 sm:px-8 lg:grid-cols-[1.05fr_0.95fr] lg:pt-20 lg:pb-0">
                <div className="text-center lg:text-start">
                    <Eyebrow className="animate-rise">
                        From Sudan to Egypt
                    </Eyebrow>

                    <h1 className="mt-7 animate-rise [animation-delay:90ms]">
                        <span className="sr-only">
                            QADI — The Art of Fragrance
                        </span>
                        <QadiWordmark className="mx-auto h-[clamp(3rem,9vw,6.5rem)] lg:mx-0" />
                        <span className="mt-5 block font-display text-[clamp(1.6rem,3.6vw,2.9rem)] leading-tight text-champagne">
                            The Art of Fragrance
                        </span>
                    </h1>

                    <div className="mt-8 flex animate-rise justify-center [animation-delay:180ms] lg:justify-start">
                        <GoldDivider width="w-24" />
                    </div>

                    <p className="mx-auto mt-8 max-w-lg animate-rise text-base leading-relaxed text-sand/70 [animation-delay:240ms] lg:mx-0">
                        Every bottle tells a story, every scent evokes an
                        emotion, and every fragrance is designed as a timeless
                        masterpiece.
                    </p>

                    <div className="mt-11 flex animate-rise flex-wrap justify-center gap-4 [animation-delay:320ms] lg:justify-start">
                        <GoldButton href="/collection">
                            Discover the Collection
                        </GoldButton>
                        <GhostButton href="/about">Our Story</GhostButton>
                    </div>
                </div>

                <div className="relative mx-auto w-full max-w-[26rem] lg:max-w-none">
                    <div
                        aria-hidden="true"
                        className="absolute inset-0 -z-10 translate-y-6 rounded-full bg-gold/10 blur-[110px]"
                    />
                    <PerfumeBottle className="animate-float drop-shadow-[0_45px_80px_rgba(5,13,52,0.9)]" />
                </div>
            </div>

            <div
                aria-hidden="true"
                className="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-b from-transparent to-midnight"
            />
        </section>
    );
}

/* ------------------------------------------------------------------ */

function Story() {
    return (
        <section id="story" className="relative py-28 sm:py-36">
            <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                <div className="grid gap-14 lg:grid-cols-[0.8fr_1.2fr] lg:gap-24">
                    <div>
                        <Eyebrow>Our Story</Eyebrow>
                        <h2 className="mt-5 text-[clamp(2rem,4vw,3.1rem)] leading-[1.1] font-light text-sand">
                            From Sudan
                            <br />
                            <span className="text-gold">to Egypt</span>
                        </h2>
                        <GoldDivider className="mt-8" width="w-16" />
                    </div>

                    <GoldFramedPanel>
                        <div className="space-y-6 text-[0.98rem] leading-[1.9] text-sand/75">
                            <p>
                                Our journey began in Sudan, where our brand
                                earned a strong reputation and became a trusted
                                name in luxury fragrances.
                            </p>
                            <p>
                                As we expanded to Egypt, we embraced a new
                                chapter with a complete rebranding, introducing
                                a fresh identity and a renewed vision.
                            </p>
                            <p className="font-display text-2xl text-champagne">
                                Starting over never stopped us — it inspired us
                                to grow stronger.
                            </p>
                            <p>
                                Today, we continue to craft premium,
                                long-lasting perfumes that blend exceptional
                                quality with timeless elegance, offering
                                fragrances that suit every taste and leave a
                                lasting impression.
                            </p>
                        </div>
                    </GoldFramedPanel>
                </div>
            </div>
        </section>
    );
}

/* ------------------------------------------------------------------ */

function Collection({ products }: { products: ProductCardData[] }) {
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
                    <Eyebrow>The Maison Collection</Eyebrow>
                    <h2 className="mt-5 text-[clamp(2rem,4.4vw,3.4rem)] leading-tight font-light text-sand">
                        Unlock Your{' '}
                        <span className="font-display text-champagne">
                            Scent Story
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
                    <GhostButton href="/shop">
                        Explore All Fragrances
                    </GhostButton>
                </div>
            </div>
        </section>
    );
}

/* ------------------------------------------------------------------ */

const pillars = [
    {
        icon: Gem,
        title: 'Discovery Sets',
        body: 'Explore the house through curated miniatures before committing to a full bottle.',
    },
    {
        icon: Key,
        title: 'Bespoke Service',
        body: 'A private consultation to compose a scent that belongs to you alone.',
    },
    {
        icon: Sparkles,
        title: 'Gift Guide',
        body: 'Elegant packaging and hand-picked pairings for every occasion.',
    },
];

function Pillars() {
    return (
        <section className="relative py-28 sm:py-32">
            <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                <div className="grid gap-12 sm:grid-cols-3">
                    {pillars.map(({ icon: Icon, title, body }) => (
                        <div key={title} className="group text-center">
                            <div className="mx-auto grid size-24 place-items-center rounded-full border border-gold/35 transition-all duration-500 group-hover:border-gold group-hover:shadow-[0_0_38px_-8px_rgba(197,143,71,0.5)]">
                                <Icon
                                    className="size-8 text-gold"
                                    strokeWidth={1.1}
                                />
                            </div>
                            <h3 className="mt-7 text-lg tracking-[0.12em] text-sand uppercase">
                                {title}
                            </h3>
                            <p className="mx-auto mt-4 max-w-xs text-sm leading-relaxed text-sand/60">
                                {body}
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
    return (
        <section className="relative overflow-hidden py-24">
            <div
                aria-hidden="true"
                className="absolute inset-0 -z-10 bg-[image:var(--gradient-field)] opacity-70"
            />
            <LatticeBackdrop className="-z-10 opacity-[0.05]" />

            <div className="mx-auto max-w-2xl px-5 text-center sm:px-8">
                <Eyebrow>Join the House</Eyebrow>
                <h2 className="mt-5 text-[clamp(1.6rem,3.2vw,2.4rem)] leading-tight font-light text-sand">
                    Be the first to discover new releases
                </h2>
                <form
                    className="mt-9 flex flex-col gap-3 sm:flex-row"
                    onSubmit={(event) => event.preventDefault()}
                >
                    <label className="sr-only" htmlFor="newsletter-email">
                        Email address
                    </label>
                    <input
                        id="newsletter-email"
                        type="email"
                        required
                        placeholder="your@email.com"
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
                        Subscribe
                    </button>
                </form>
                <p className="mt-4 text-xs text-sand/40">
                    No spam — only new arrivals and private events.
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
