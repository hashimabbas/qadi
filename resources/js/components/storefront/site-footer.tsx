import { Link } from '@inertiajs/react';
import { Facebook, Instagram, Mail, MapPin, Phone } from 'lucide-react';
import { QadiMark, QadiWordmark } from '@/components/brand/qadi-mark';
import { GoldDivider, LatticeBackdrop } from './ornaments';

const columns = [
    {
        title: 'Shop',
        links: [
            { label: 'All Fragrances', href: '/shop' },
            { label: 'The Maison Collection', href: '/collection' },
            { label: 'Discovery Sets', href: '/shop?type=discovery' },
            { label: 'Gift Guide', href: '/shop?type=gift' },
        ],
    },
    {
        title: 'The House',
        links: [
            { label: 'Our Story', href: '/about' },
            { label: 'Craftsmanship', href: '/about#mission' },
            { label: 'Contact', href: '/contact' },
        ],
    },
    {
        title: 'Service',
        links: [
            { label: 'Shipping & Delivery', href: '/shipping' },
            { label: 'Returns', href: '/returns' },
            { label: 'Track Your Order', href: '/orders/track' },
            { label: 'Privacy Policy', href: '/privacy' },
        ],
    },
];

export function SiteFooter() {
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
                            Premium, long-lasting perfumes that blend
                            exceptional quality with timeless elegance — crafted
                            for every taste, made to leave a lasting impression.
                        </p>
                        <div className="mt-7 flex items-center gap-3">
                            <SocialLink
                                href="https://instagram.com"
                                label="Instagram"
                            >
                                <Instagram className="size-4" />
                            </SocialLink>
                            <SocialLink
                                href="https://facebook.com"
                                label="Facebook"
                            >
                                <Facebook className="size-4" />
                            </SocialLink>
                            <SocialLink
                                href="mailto:hello@qadi.com"
                                label="Email"
                            >
                                <Mail className="size-4" />
                            </SocialLink>
                        </div>
                    </div>

                    <div className="grid gap-10 sm:grid-cols-3">
                        {columns.map((column) => (
                            <div key={column.title}>
                                <h3 className="text-[0.72rem] tracking-[0.28em] text-gold uppercase">
                                    {column.title}
                                </h3>
                                <ul className="mt-5 space-y-3">
                                    {column.links.map((link) => (
                                        <li key={link.label}>
                                            <Link
                                                href={link.href}
                                                className="text-sm text-sand/65 transition-colors hover:text-gold"
                                            >
                                                {link.label}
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
                    <div className="flex flex-wrap items-center justify-center gap-x-8 gap-y-3 text-xs text-sand/55">
                        <span className="inline-flex items-center gap-2">
                            <MapPin className="size-3.5 text-gold/70" />
                            Cairo, Egypt
                        </span>
                        <span className="inline-flex items-center gap-2">
                            <Phone className="size-3.5 text-gold/70" />
                            <span dir="ltr">+20 100 000 0000</span>
                        </span>
                    </div>
                    <p className="text-xs tracking-[0.18em] text-sand/40 uppercase">
                        © {new Date().getFullYear()} QADI · The Art of Fragrance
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
