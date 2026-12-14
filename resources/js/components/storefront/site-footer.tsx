import { Link } from '@inertiajs/react';
import { Facebook, Instagram, Mail, MapPin } from 'lucide-react';
import { TikTok } from '@/components/storefront/social-icons';
import { QadiMark, QadiWordmark } from '@/components/brand/qadi-mark';
import { useTranslations } from '@/lib/i18n';
import { GoldDivider, LatticeBackdrop } from './ornaments';

/**
 * Keys and paths; the words come from `storefront.footer`.
 *
 * Every href here was checked against `route:list` and then driven over
 * HTTP. Four of them answered 404 — `/collection`, `/shipping`,
 * `/returns` and `/orders/track` — and two more, `?type=discovery` and
 * `?type=gift`, were quietly ignored: `type` is not one of the shop's
 * filters, so both "links" showed the whole catalogue. A footer is the
 * one piece of furniture on every page, which made these the most-shipped
 * broken links in the project, and a suite that renders pages rather than
 * following links could not see any of it.
 *
 * What is left either has a route or is a clause of a page that does:
 * delivery and returns are both sections of the terms of sale until they
 * are given pages of their own. `/orders/track` is back because it was
 * built — a phone-number lookup, not the customer account area, which
 * is still ahead.
 *
 * The Gift Guide went with them, and not because it 404'd.
 * `/shop?occasion=special` is a filter the controller validates against
 * the `occasions` table, which staff edit in the admin: rename that slug
 * and a link in the footer of every page starts bouncing customers back
 * with "the selected occasion is invalid". The shop's own filter panel
 * offers the occasions from the database, which is the only place that
 * cannot fall out of step with it. One honest row is better than a
 * second that depends on a row nobody knows is load-bearing.
 */
const columns = [
    {
        key: 'shop',
        links: [{ key: 'all_fragrances', href: '/shop' }],
    },
    {
        key: 'house',
        links: [
            { key: 'our_story', href: '/about' },
            { key: 'craftsmanship', href: '/about#mission' },
            { key: 'contact', href: '/contact' },
        ],
    },
    {
        key: 'service',
        links: [
            { key: 'shipping', href: '/terms' },
            { key: 'returns', href: '/terms' },
            { key: 'track_order', href: '/orders/track' },
            { key: 'privacy', href: '/privacy' },
            { key: 'terms', href: '/terms' },
        ],
    },
];

/**
 * The house's own accounts, given by the client on 2026-12-14.
 *
 * QADI runs a separate account per country — Sudan is where the house
 * began, Egypt is where it trades — so these are six accounts and not
 * three. Egypt leads because this shop only ships inside Egypt.
 *
 * The URLs the client sent carried share tokens (`igsi`, `_t`, `rdid`,
 * `share_url`); they are one-time parameters from whichever phone the
 * link was copied on, they expire, and they are nobody's business here.
 * Stripped to the canonical profile address.
 */
const SOCIALS = [
    {
        key: 'egypt',
        accounts: [
            {
                network: 'Instagram',
                icon: Instagram,
                href: 'https://www.instagram.com/qadifragrance',
            },
            {
                network: 'TikTok',
                icon: TikTok,
                href: 'https://www.tiktok.com/@qadi.perfume.eg',
            },
            {
                network: 'Facebook',
                icon: Facebook,
                href: 'https://www.facebook.com/people/QADI-Perfume-EG/61593475266146/',
            },
        ],
    },
    {
        key: 'sudan',
        accounts: [
            {
                network: 'Instagram',
                icon: Instagram,
                href: 'https://www.instagram.com/qadi.fragrance',
            },
            {
                network: 'TikTok',
                icon: TikTok,
                href: 'https://www.tiktok.com/@qadi.perfume.sd',
            },
            {
                network: 'Facebook',
                icon: Facebook,
                href: 'https://www.facebook.com/people/QADI-Perfume-SD/61593511444346/',
            },
        ],
    },
] as const;

export function SiteFooter() {
    const { t, url } = useTranslations();

    return (
        <footer className="relative overflow-hidden border-t border-gold/15 bg-midnight">
            <LatticeBackdrop />
            <div
                aria-hidden="true"
                className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold/60 to-transparent"
            />

            <div className="relative mx-auto max-w-[1400px] px-5 pt-20 pb-10 sm:px-8">
                <div className="grid gap-14 lg:grid-cols-[1.3fr_2fr]">
                    <div>
                        <div className="flex flex-col items-start gap-4">
                            <QadiMark className="h-16" />
                            <QadiWordmark className="h-7" />
                        </div>
                        <p className="mt-5 max-w-sm text-sm leading-relaxed text-sand/60">
                            {t('home.story.three')}
                        </p>
                        {/* The handles arrived from the client on
                            2026-12-14. The address below has not: it is
                            still the one printed on the brand book, and
                            the roadmap says so. */}
                        <div className="mt-7 space-y-4">
                            {SOCIALS.map((country) => (
                                <div
                                    key={country.key}
                                    className="flex items-center gap-3"
                                >
                                    {/* The house keeps a separate account
                                        per country, so the row has to say
                                        which one it is: six unlabelled
                                        icons would send an Egyptian
                                        customer to the Sudanese page. */}
                                    <span className="w-14 shrink-0 text-[0.62rem] tracking-[0.18em] text-sand/40 uppercase">
                                        {t(`footer.${country.key}`)}
                                    </span>
                                    {country.accounts.map((account) => (
                                        <SocialLink
                                            key={account.href}
                                            href={account.href}
                                            label={t('footer.follow_on', {
                                                network: account.network,
                                                country: t(
                                                    `footer.${country.key}`,
                                                ),
                                            })}
                                        >
                                            <account.icon className="size-4" />
                                        </SocialLink>
                                    ))}
                                </div>
                            ))}

                            <div className="flex items-center gap-3">
                                {/* Empty, but the same width as the two
                                    country labels: without it the mail
                                    icon starts at the edge and the three
                                    rows read as a ragged column. */}
                                <span
                                    aria-hidden="true"
                                    className="w-14 shrink-0"
                                />
                                <SocialLink
                                    href="mailto:hello@qadi.com"
                                    label={t('footer.email')}
                                >
                                    <Mail className="size-4" />
                                </SocialLink>
                            </div>
                        </div>
                    </div>

                    <div className="grid gap-10 sm:grid-cols-3">
                        {columns.map((column) => (
                            <div key={column.key}>
                                <h3 className="text-[0.72rem] tracking-[0.28em] text-gold uppercase">
                                    {t(`footer.${column.key}`)}
                                </h3>
                                <ul className="mt-5 space-y-3">
                                    {column.links.map((link) => (
                                        <li key={link.key}>
                                            <Link
                                                href={url(link.href)}
                                                className="text-sm text-sand/65 transition-colors hover:text-gold"
                                            >
                                                {t(`footer.${link.key}`)}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="mt-16 flex flex-col items-center gap-6 border-t border-gold/10 pt-10 text-center">
                    <GoldDivider width="w-20" />
                    {/* The telephone number that used to sit beside the
                        city was `+20 100 000 0000` — an invented number,
                        printed as fact on every page of the shop, which a
                        customer would have dialled. The real one is a
                        blank the client has still to fill in, and
                        `/contact` already says so rather than guessing.
                        One line of truth is better than two with a lie in
                        it. */}
                    <div className="flex flex-wrap items-center justify-center gap-x-8 gap-y-3 text-xs text-sand/55">
                        <span className="inline-flex items-center gap-2">
                            <MapPin className="size-3.5 text-gold/70" />
                            {t('footer.city')}
                        </span>
                    </div>
                    <p className="text-xs tracking-[0.18em] text-sand/40 uppercase">
                        © {new Date().getFullYear()} QADI · {t('home.title')} ·{' '}
                        {t('footer.rights')}
                    </p>
                </div>
            </div>
        </footer>
    );
}

function SocialLink({
    href,
    label,
    children,
}: {
    href: string;
    label: string;
    children: React.ReactNode;
}) {
    return (
        <a
            href={href}
            aria-label={label}
            target="_blank"
            rel="noreferrer"
            className="grid size-10 place-items-center rounded-full border border-gold/25 text-sand/70 transition-all duration-300 hover:border-gold hover:text-gold"
        >
            {children}
        </a>
    );
}
