import { Head, Link, router } from '@inertiajs/react';
import { Search, SlidersHorizontal, X } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { BrandButton } from '@/components/storefront/button';
import { BagBar, BagBarSpacer } from '@/components/storefront/bag-bar';
import { Select } from '@/components/storefront/form';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import {
    ProductCard,
    ProductCardSkeleton,
} from '@/components/storefront/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type {
    PageLink,
    Paginated,
    ProductCard as ProductCardData,
    ShopFilters,
    ShopOptions,
} from '@/types/catalog';

/** The sort keys the server sends, mapped to their translation keys. */
const SORT_KEYS: Record<string, string> = {
    newest: 'shop.sort.newest',
    'price-asc': 'shop.sort.price_asc',
    'price-desc': 'shop.sort.price_desc',
    name: 'shop.sort.name',
};

interface Props {
    products: Paginated<ProductCardData>;
    filters: ShopFilters;
    options: ShopOptions;
}

export default function ShopIndex({ products, filters, options }: Props) {
    const { t, choice, url } = useTranslations();
    const [open, setOpen] = useState(false);

    /**
     * Whether the grid is being re-fetched.
     *
     * Every filter was a silent request: the old results sat there
     * unchanged for as long as the round trip took, so a slow connection
     * looked exactly like a filter that does nothing. Inertia's own
     * progress bar is a hairline at the very top of the window, which
     * nobody looking at a filter panel is watching.
     *
     * Only visits to this same path count — clicking into a fragrance is
     * also a visit, and replacing the grid with skeletons on the way out
     * of the page would flash for no reason.
     */
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        const here = (event: Event): boolean => {
            const visit = (event as CustomEvent).detail?.visit;

            return visit?.url?.pathname === window.location.pathname;
        };

        const offStart = router.on('start', (event) => {
            if (here(event)) setBusy(true);
        });
        const offFinish = router.on('finish', () => setBusy(false));

        return () => {
            offStart();
            offFinish();
        };
    }, []);

    /**
     * Every filter change is a visit to the same URL with new query
     * parameters, so the result is shareable and the back button works.
     * Only the grid is re-fetched.
     */
    const apply = useCallback(
        (changes: Partial<ShopFilters>) => {
            const next: Record<string, string> = {};
            const merged = { ...filters, ...changes };

            Object.entries(merged).forEach(([key, value]) => {
                if (value === null || value === '' || value === false) return;
                if (key === 'sort' && value === 'newest') return;
                next[key] = String(value);
            });

            router.get(url('/shop'), next, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['products', 'filters'],
            });
        },
        [filters, url],
    );

    const activeCount = [
        filters.q,
        filters.family,
        filters.occasion,
        filters.gender,
        filters.min,
        filters.max,
        filters.inStock || null,
    ].filter(Boolean).length;

    return (
        <StorefrontLayout>
            <Head title={t('shop.title')} />

            <section className="relative overflow-hidden pt-36 pb-14">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-10 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.05]" />

                <div className="mx-auto max-w-[1400px] px-5 text-center sm:px-8">
                    <Eyebrow>{t('shop.eyebrow')}</Eyebrow>
                    <h1 className="mt-5 text-[clamp(2.2rem,5vw,3.6rem)] leading-tight font-light text-sand">
                        {t('shop.heading')}
                    </h1>
                    <div className="mt-6 flex justify-center">
                        <GoldDivider width="w-24" />
                    </div>
                </div>
            </section>

            <section className="pb-28">
                <div className="mx-auto max-w-[1400px] px-5 sm:px-8">
                    <Toolbar
                        filters={filters}
                        options={options}
                        total={products.meta.total}
                        activeCount={activeCount}
                        onApply={apply}
                        onOpenFilters={() => setOpen(true)}
                    />

                    <ActiveFilters
                        filters={filters}
                        options={options}
                        onApply={apply}
                    />

                    <div className="mt-8 grid gap-10 lg:grid-cols-[16rem_1fr]">
                        <aside className="hidden lg:block">
                            <FilterPanel
                                filters={filters}
                                options={options}
                                onApply={apply}
                            />
                        </aside>

                        <div>
                            {/* Said once, out loud, for a reader who cannot
                                see the grid dim. */}
                            <p aria-live="polite" className="sr-only">
                                {busy
                                    ? t('shop.loading')
                                    : choice(
                                          'shop.results',
                                          products.meta.total,
                                      )}
                            </p>

                            {busy ? (
                                <SkeletonGrid
                                    count={Math.max(
                                        products.data.length || 6,
                                        3,
                                    )}
                                />
                            ) : products.data.length === 0 ? (
                                <EmptyState
                                    onReset={() => router.get(url('/shop'))}
                                />
                            ) : (
                                <>
                                    <div className="grid gap-7 sm:grid-cols-2 xl:grid-cols-3">
                                        {products.data.map((product) => (
                                            <ProductCard
                                                key={product.slug}
                                                product={product}
                                            />
                                        ))}
                                    </div>

                                    {products.meta.total > 0 && (
                                        <p className="mt-10 text-center text-xs tracking-[0.14em] text-sand/40 uppercase">
                                            {t('shop.showing', {
                                                from: products.meta.from ?? 0,
                                                to: products.meta.to ?? 0,
                                                total: products.meta.total,
                                            })}
                                        </p>
                                    )}

                                    <Pagination links={products.meta.links} />
                                </>
                            )}
                        </div>
                    </div>
                </div>
            </section>

            <MobileFilterDrawer open={open} onClose={() => setOpen(false)}>
                <FilterPanel
                    filters={filters}
                    options={options}
                    onApply={(changes) => {
                        apply(changes);
                        setOpen(false);
                    }}
                />
            </MobileFilterDrawer>
            {/* Browsing is exactly when the bag stops being visible:
                the header scrolls away and the glyph goes with it. */}
            <BagBarSpacer />
            <BagBar />
        </StorefrontLayout>
    );
}

/* ------------------------------------------------------------------ */

function Toolbar({
    filters,
    options,
    total,
    activeCount,
    onApply,
    onOpenFilters,
}: {
    filters: ShopFilters;
    options: ShopOptions;
    total: number;
    activeCount: number;
    onApply: (changes: Partial<ShopFilters>) => void;
    onOpenFilters: () => void;
}) {
    const { t, choice } = useTranslations();
    const [term, setTerm] = useState(filters.q ?? '');
    const typed = useRef(false);

    // Keep the box in step when the URL changes from elsewhere (back
    // button, a cleared filter) without fighting what is being typed.
    useEffect(() => setTerm(filters.q ?? ''), [filters.q]);

    /**
     * Searches as the customer types, a beat behind them.
     *
     * Enter still works, and had to before — which meant somebody who
     * typed a note and then looked at the grid saw nothing happen and
     * concluded the search was broken. 450ms is long enough that a whole
     * word is one request rather than six.
     *
     * `typed` guards the first run: this effect also fires when the box
     * is synced from the URL above, and without it every arrival on a
     * filtered page would re-request the page it is already showing.
     */
    useEffect(() => {
        if (!typed.current) return;

        const current = filters.q ?? '';

        if (term.trim() === current) return;

        const timer = window.setTimeout(
            () => onApply({ q: term.trim() || null }),
            450,
        );

        return () => window.clearTimeout(timer);
        // `onApply` is rebuilt on every filter change; depending on it
        // would restart the timer mid-word.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [term, filters.q]);

    return (
        <div className="flex flex-wrap items-center gap-4 border-y border-gold/15 py-5">
            <form
                className="relative flex-1 basis-64"
                onSubmit={(event) => {
                    event.preventDefault();
                    onApply({ q: term.trim() || null });
                }}
            >
                <Search className="pointer-events-none absolute start-4 top-1/2 size-4 -translate-y-1/2 text-sand/40" />
                <input
                    type="search"
                    value={term}
                    onChange={(event) => {
                        typed.current = true;
                        setTerm(event.target.value);
                    }}
                    placeholder={t('shop.search')}
                    aria-label={t('shop.search_label')}
                    className="h-11 w-full rounded-sm border border-gold/20 bg-midnight/60 ps-11 pe-4 text-sm text-sand transition-colors outline-none placeholder:text-sand/35 focus:border-gold"
                />
                {term && (
                    <button
                        type="button"
                        onClick={() => {
                            typed.current = true;
                            setTerm('');
                        }}
                        aria-label={t('shop.clear_search')}
                        className="absolute end-3 top-1/2 grid size-6 -translate-y-1/2 place-items-center rounded-full text-sand/45 transition-colors hover:text-gold"
                    >
                        <X className="size-3.5" />
                    </button>
                )}
            </form>

            <p className="hidden text-xs tracking-[0.14em] text-sand/50 uppercase sm:block">
                {choice('shop.results', total)}
            </p>

            <label className="flex items-center gap-2">
                <span className="sr-only">{t('shop.sort_by')}</span>
                <Select
                    value={filters.sort}
                    onChange={(event) => onApply({ sort: event.target.value })}
                    className="h-11 w-auto"
                >
                    {options.sorts.map((sort) => (
                        <option key={sort} value={sort}>
                            {SORT_KEYS[sort] ? t(SORT_KEYS[sort]) : sort}
                        </option>
                    ))}
                </Select>
            </label>

            <button
                type="button"
                onClick={onOpenFilters}
                className="inline-flex h-11 items-center gap-2 rounded-sm border border-gold/35 px-4 text-xs tracking-[0.16em] text-champagne uppercase lg:hidden"
            >
                <SlidersHorizontal className="size-4" />
                {t('shop.filters')}
                {activeCount > 0 && (
                    <span className="grid size-5 place-items-center rounded-full bg-gold text-[0.65rem] font-semibold text-midnight">
                        {activeCount}
                    </span>
                )}
            </button>
        </div>
    );
}

/* ------------------------------------------------------------------ */

function FilterPanel({
    filters,
    options,
    onApply,
}: {
    filters: ShopFilters;
    options: ShopOptions;
    onApply: (changes: Partial<ShopFilters>) => void;
}) {
    const { t, url } = useTranslations();

    return (
        <div className="space-y-9">
            <FilterGroup label={t('shop.family')}>
                <RadioRow
                    label={t('shop.all_families')}
                    checked={!filters.family}
                    onSelect={() => onApply({ family: null })}
                />
                {options.families.map((family) => (
                    <RadioRow
                        key={family.slug}
                        label={family.name}
                        checked={filters.family === family.slug}
                        onSelect={() => onApply({ family: family.slug })}
                    />
                ))}
            </FilterGroup>

            <FilterGroup label={t('shop.gender')}>
                <RadioRow
                    label={t('shop.everyone')}
                    checked={!filters.gender}
                    onSelect={() => onApply({ gender: null })}
                />
                {options.genders.map((gender) => (
                    <RadioRow
                        key={gender.value}
                        label={gender.label}
                        checked={filters.gender === gender.value}
                        onSelect={() => onApply({ gender: gender.value })}
                    />
                ))}
            </FilterGroup>

            {options.occasions.length > 0 && (
                <FilterGroup label={t('shop.occasion')}>
                    <RadioRow
                        label={t('shop.any_occasion')}
                        checked={!filters.occasion}
                        onSelect={() => onApply({ occasion: null })}
                    />
                    {options.occasions.map((occasion) => (
                        <RadioRow
                            key={occasion.slug}
                            label={occasion.name}
                            checked={filters.occasion === occasion.slug}
                            onSelect={() =>
                                onApply({ occasion: occasion.slug })
                            }
                        />
                    ))}
                </FilterGroup>
            )}

            <FilterGroup label={t('shop.availability')}>
                <label className="flex cursor-pointer items-center gap-3 py-1.5 text-sm text-sand/70 hover:text-sand">
                    <input
                        type="checkbox"
                        checked={filters.inStock}
                        onChange={(event) =>
                            onApply({ inStock: event.target.checked })
                        }
                        className="size-4 accent-[#C58F47]"
                    />
                    {t('shop.in_stock_only')}
                </label>
            </FilterGroup>

            <PriceFilter
                filters={filters}
                options={options}
                onApply={onApply}
            />

            <Link
                href={url('/shop')}
                className="inline-block text-xs tracking-[0.16em] text-gold uppercase underline-offset-4 hover:underline"
            >
                {t('shop.clear')}
            </Link>
        </div>
    );
}

function PriceFilter({
    filters,
    options,
    onApply,
}: {
    filters: ShopFilters;
    options: ShopOptions;
    onApply: (changes: Partial<ShopFilters>) => void;
}) {
    const { t } = useTranslations();
    const [min, setMin] = useState(filters.min?.toString() ?? '');
    const [max, setMax] = useState(filters.max?.toString() ?? '');

    useEffect(() => {
        setMin(filters.min?.toString() ?? '');
        setMax(filters.max?.toString() ?? '');
    }, [filters.min, filters.max]);

    return (
        <FilterGroup label={t('shop.price')}>
            <form
                className="flex items-center gap-2"
                onSubmit={(event) => {
                    event.preventDefault();
                    onApply({
                        min: min === '' ? null : Number(min),
                        max: max === '' ? null : Number(max),
                    });
                }}
            >
                <input
                    type="number"
                    inputMode="numeric"
                    min={0}
                    value={min}
                    onChange={(event) => setMin(event.target.value)}
                    placeholder={t('shop.min')}
                    aria-label={t('shop.min_label')}
                    className="h-10 w-full rounded-sm border border-gold/20 bg-midnight/60 px-3 text-sm text-sand outline-none placeholder:text-sand/35 focus:border-gold"
                />
                <span className="text-sand/40">—</span>
                <input
                    type="number"
                    inputMode="numeric"
                    min={0}
                    value={max}
                    onChange={(event) => setMax(event.target.value)}
                    placeholder={t('shop.max')}
                    aria-label={t('shop.max_label')}
                    className="h-10 w-full rounded-sm border border-gold/20 bg-midnight/60 px-3 text-sm text-sand outline-none placeholder:text-sand/35 focus:border-gold"
                />
                <button
                    type="submit"
                    className="h-10 shrink-0 rounded-sm border border-gold/40 px-3 text-xs tracking-wider text-champagne uppercase hover:bg-gold/10"
                >
                    {t('shop.apply')}
                </button>
            </form>
            <p className="mt-2 text-xs text-sand/40">
                {options.priceRange.minFormatted} –{' '}
                {options.priceRange.maxFormatted}
            </p>
        </FilterGroup>
    );
}

function FilterGroup({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div>
            <h2 className="text-[0.68rem] tracking-[0.26em] text-gold uppercase">
                {label}
            </h2>
            <div className="mt-4">{children}</div>
        </div>
    );
}

function RadioRow({
    label,
    checked,
    onSelect,
}: {
    label: string;
    checked: boolean;
    onSelect: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-pressed={checked}
            className={cn(
                'block w-full py-1.5 text-start text-sm transition-colors',
                checked ? 'text-gold' : 'text-sand/65 hover:text-sand',
            )}
        >
            <span
                className={cn(
                    'me-2.5 inline-block size-1.5 rounded-full align-middle transition-colors',
                    checked ? 'bg-gold' : 'bg-sand/25',
                )}
            />
            {label}
        </button>
    );
}

/* ------------------------------------------------------------------ */

function MobileFilterDrawer({
    open,
    onClose,
    children,
}: {
    open: boolean;
    onClose: () => void;
    children: React.ReactNode;
}) {
    const { t } = useTranslations();

    return (
        <div
            className={cn(
                'fixed inset-0 z-60 lg:hidden',
                open ? 'pointer-events-auto' : 'pointer-events-none',
            )}
            aria-hidden={!open}
        >
            <button
                type="button"
                tabIndex={open ? 0 : -1}
                aria-label={t('shop.close_filters')}
                onClick={onClose}
                className={cn(
                    'absolute inset-0 bg-midnight/80 backdrop-blur-sm transition-opacity duration-300',
                    open ? 'opacity-100' : 'opacity-0',
                )}
            />
            <div
                className={cn(
                    'absolute inset-y-0 end-0 w-[min(22rem,88vw)] overflow-y-auto',
                    'border-s border-gold/20 bg-midnight p-7 transition-transform duration-400',
                    open
                        ? 'translate-x-0'
                        : 'translate-x-full rtl:-translate-x-full',
                )}
            >
                <div className="mb-7 flex items-center justify-between">
                    <h2 className="text-sm tracking-[0.2em] text-sand uppercase">
                        {t('shop.filters')}
                    </h2>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label={t('shop.close_filters')}
                        className="text-sand/70 hover:text-gold"
                    >
                        <X className="size-5" />
                    </button>
                </div>
                {children}
            </div>
        </div>
    );
}

function EmptyState({ onReset }: { onReset: () => void }) {
    const { t } = useTranslations();

    return (
        <div className="rounded-sm border border-gold/15 py-24 text-center">
            <p className="font-display text-3xl text-champagne">
                {t('shop.empty_title')}
            </p>
            <p className="mx-auto mt-4 max-w-sm text-sm text-sand/55">
                {t('shop.empty_body')}
            </p>
            <BrandButton
                variant="ghost"
                size="md"
                onClick={onReset}
                className="mt-8"
            >
                {t('shop.clear')}
            </BrandButton>
        </div>
    );
}

function Pagination({ links }: { links: PageLink[] }) {
    const { t } = useTranslations();

    if (links.length <= 3) return null;

    return (
        <nav
            aria-label={t('shop.pagination')}
            className="mt-14 flex flex-wrap justify-center gap-2"
        >
            {links.map((link, index) => {
                const label = link.label
                    .replace('&laquo; Previous', '‹')
                    .replace('Next &raquo;', '›');

                if (!link.url) {
                    return (
                        <span
                            key={index}
                            className="grid h-10 min-w-10 place-items-center px-3 text-sm text-sand/25"
                        >
                            {label}
                        </span>
                    );
                }

                return (
                    <Link
                        key={index}
                        href={link.url}
                        preserveScroll
                        aria-current={link.active ? 'page' : undefined}
                        className={cn(
                            'grid h-10 min-w-10 place-items-center rounded-sm border px-3 text-sm transition-colors',
                            link.active
                                ? 'border-gold bg-gold/15 text-gold'
                                : 'border-gold/20 text-sand/70 hover:border-gold/50 hover:text-sand',
                        )}
                    >
                        {label}
                    </Link>
                );
            })}
        </nav>
    );
}

/* ------------------------------------------------------------------ */

/**
 * What is actually being filtered on, as removable chips.
 *
 * The panel already shows this — on a desktop, scrolled to, one group at
 * a time. On a phone it is behind a drawer, so the only hint that three
 * filters are narrowing the grid was a number on the Filters button. A
 * customer who cannot see why the shop has four bottles in it decides the
 * shop has four bottles.
 */
function ActiveFilters({
    filters,
    options,
    onApply,
}: {
    filters: ShopFilters;
    options: ShopOptions;
    onApply: (changes: Partial<ShopFilters>) => void;
}) {
    const { t } = useTranslations();

    const chips: { key: string; label: string; clear: Partial<ShopFilters> }[] =
        [];

    if (filters.q) {
        chips.push({
            key: 'q',
            label: `“${filters.q}”`,
            clear: { q: null },
        });
    }

    const family = options.families.find(
        (item) => item.slug === filters.family,
    );

    if (family) {
        chips.push({
            key: 'family',
            label: family.name,
            clear: { family: null },
        });
    }

    const gender = options.genders.find(
        (item) => item.value === filters.gender,
    );

    if (gender) {
        chips.push({
            key: 'gender',
            label: gender.label,
            clear: { gender: null },
        });
    }

    const occasion = options.occasions.find(
        (item) => item.slug === filters.occasion,
    );

    if (occasion) {
        chips.push({
            key: 'occasion',
            label: occasion.name,
            clear: { occasion: null },
        });
    }

    // One chip for the pair: they are a single range, and clearing half
    // of it leaves a filter nobody asked for.
    if (filters.min !== null || filters.max !== null) {
        chips.push({
            key: 'price',
            label: t('shop.price_between', {
                min: filters.min ?? options.priceRange.minFormatted,
                max: filters.max ?? options.priceRange.maxFormatted,
            }),
            clear: { min: null, max: null },
        });
    }

    if (filters.inStock) {
        chips.push({
            key: 'inStock',
            label: t('shop.in_stock_only'),
            clear: { inStock: false },
        });
    }

    if (chips.length === 0) return null;

    return (
        <div className="mt-5 flex flex-wrap items-center gap-2">
            <span className="text-[0.66rem] tracking-[0.22em] text-sand/40 uppercase">
                {t('shop.active_filters')}
            </span>

            {chips.map((chip) => (
                <button
                    key={chip.key}
                    type="button"
                    onClick={() => onApply(chip.clear)}
                    aria-label={t('shop.remove_filter', { filter: chip.label })}
                    className={cn(
                        'inline-flex items-center gap-2 rounded-full border border-gold/30 bg-gold/5',
                        'py-1.5 ps-3.5 pe-2.5 text-xs text-champagne',
                        'transition-colors hover:border-gold hover:bg-gold/15',
                    )}
                >
                    {chip.label}
                    <X className="size-3 text-gold/70" aria-hidden="true" />
                </button>
            ))}
        </div>
    );
}

/** The grid's silhouette while the next page of results is in flight. */
function SkeletonGrid({ count }: { count: number }) {
    return (
        <div className="grid gap-7 sm:grid-cols-2 xl:grid-cols-3">
            {Array.from({ length: count }, (_, index) => (
                <ProductCardSkeleton key={index} />
            ))}
        </div>
    );
}
