import { Head, Link, router } from '@inertiajs/react';
import { Search, SlidersHorizontal, X } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import {
    Eyebrow,
    GoldDivider,
    LatticeBackdrop,
} from '@/components/storefront/ornaments';
import { ProductCard } from '@/components/storefront/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import { cn } from '@/lib/utils';
import type {
    PageLink,
    Paginated,
    ProductCard as ProductCardData,
    ShopFilters,
    ShopOptions,
} from '@/types/catalog';

const SORT_LABELS: Record<string, string> = {
    newest: 'Newest first',
    'price-asc': 'Price: low to high',
    'price-desc': 'Price: high to low',
    name: 'Alphabetical',
};

interface Props {
    products: Paginated<ProductCardData>;
    filters: ShopFilters;
    options: ShopOptions;
}

export default function ShopIndex({ products, filters, options }: Props) {
    const [open, setOpen] = useState(false);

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

            router.get('/shop', next, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['products', 'filters'],
            });
        },
        [filters],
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
            <Head title="Shop" />

            <section className="relative overflow-hidden pt-36 pb-14">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-10 bg-[image:var(--gradient-field)]"
                />
                <LatticeBackdrop className="-z-10 opacity-[0.05]" />

                <div className="mx-auto max-w-[1400px] px-5 text-center sm:px-8">
                    <Eyebrow>The Collection</Eyebrow>
                    <h1 className="mt-5 text-[clamp(2.2rem,5vw,3.6rem)] leading-tight font-light text-sand">
                        Every Fragrance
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

                    <div className="mt-8 grid gap-10 lg:grid-cols-[16rem_1fr]">
                        <aside className="hidden lg:block">
                            <FilterPanel
                                filters={filters}
                                options={options}
                                onApply={apply}
                            />
                        </aside>

                        <div>
                            {products.data.length === 0 ? (
                                <EmptyState
                                    onReset={() => router.get('/shop')}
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
    const [term, setTerm] = useState(filters.q ?? '');

    // Keep the box in step when the URL changes from elsewhere (back
    // button, a cleared filter) without fighting what is being typed.
    useEffect(() => setTerm(filters.q ?? ''), [filters.q]);

    return (
        <div className="flex flex-wrap items-center gap-4 border-y border-gold/15 py-5">
            <form
                className="relative flex-1 basis-64"
                onSubmit={(event) => {
                    event.preventDefault();
                    onApply({ q: term || null });
                }}
            >
                <Search className="pointer-events-none absolute start-4 top-1/2 size-4 -translate-y-1/2 text-sand/40" />
                <input
                    type="search"
                    value={term}
                    onChange={(event) => setTerm(event.target.value)}
                    placeholder="Search by name or note…"
                    aria-label="Search fragrances"
                    className="h-11 w-full rounded-sm border border-gold/20 bg-midnight/60 ps-11 pe-4 text-sm text-sand transition-colors outline-none placeholder:text-sand/35 focus:border-gold"
                />
            </form>

            <p className="hidden text-xs tracking-[0.14em] text-sand/50 uppercase sm:block">
                {total} {total === 1 ? 'fragrance' : 'fragrances'}
            </p>

            <label className="flex items-center gap-2">
                <span className="sr-only">Sort by</span>
                <select
                    value={filters.sort}
                    onChange={(event) => onApply({ sort: event.target.value })}
                    className="h-11 rounded-sm border border-gold/20 bg-midnight/60 px-3 text-sm text-sand outline-none focus:border-gold"
                >
                    {options.sorts.map((sort) => (
                        <option key={sort} value={sort} className="bg-midnight">
                            {SORT_LABELS[sort] ?? sort}
                        </option>
                    ))}
                </select>
            </label>

            <button
                type="button"
                onClick={onOpenFilters}
                className="inline-flex h-11 items-center gap-2 rounded-sm border border-gold/35 px-4 text-xs tracking-[0.16em] text-champagne uppercase lg:hidden"
            >
                <SlidersHorizontal className="size-4" />
                Filters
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
    return (
        <div className="space-y-9">
            <FilterGroup label="Olfactory family">
                <RadioRow
                    label="All families"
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

            <FilterGroup label="Intended for">
                <RadioRow
                    label="Everyone"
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
                <FilterGroup label="Occasion">
                    <RadioRow
                        label="Any occasion"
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

            <FilterGroup label="Availability">
                <label className="flex cursor-pointer items-center gap-3 py-1.5 text-sm text-sand/70 hover:text-sand">
                    <input
                        type="checkbox"
                        checked={filters.inStock}
                        onChange={(event) =>
                            onApply({ inStock: event.target.checked })
                        }
                        className="size-4 accent-[#C58F47]"
                    />
                    In stock only
                </label>
            </FilterGroup>

            <PriceFilter
                filters={filters}
                options={options}
                onApply={onApply}
            />

            <Link
                href="/shop"
                className="inline-block text-xs tracking-[0.16em] text-gold uppercase underline-offset-4 hover:underline"
            >
                Clear all filters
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
    const [min, setMin] = useState(filters.min?.toString() ?? '');
    const [max, setMax] = useState(filters.max?.toString() ?? '');

    useEffect(() => {
        setMin(filters.min?.toString() ?? '');
        setMax(filters.max?.toString() ?? '');
    }, [filters.min, filters.max]);

    return (
        <FilterGroup label="Price">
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
                    placeholder="Min"
                    aria-label="Minimum price"
                    className="h-10 w-full rounded-sm border border-gold/20 bg-midnight/60 px-3 text-sm text-sand outline-none placeholder:text-sand/35 focus:border-gold"
                />
                <span className="text-sand/40">—</span>
                <input
                    type="number"
                    inputMode="numeric"
                    min={0}
                    value={max}
                    onChange={(event) => setMax(event.target.value)}
                    placeholder="Max"
                    aria-label="Maximum price"
                    className="h-10 w-full rounded-sm border border-gold/20 bg-midnight/60 px-3 text-sm text-sand outline-none placeholder:text-sand/35 focus:border-gold"
                />
                <button
                    type="submit"
                    className="h-10 shrink-0 rounded-sm border border-gold/40 px-3 text-xs tracking-wider text-champagne uppercase hover:bg-gold/10"
                >
                    Go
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
                aria-label="Close filters"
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
                        Filters
                    </h2>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Close filters"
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
    return (
        <div className="rounded-sm border border-gold/15 py-24 text-center">
            <p className="font-display text-3xl text-champagne">
                Nothing matches yet
            </p>
            <p className="mx-auto mt-4 max-w-sm text-sm text-sand/55">
                No fragrance fits this combination. Try widening the price range
                or clearing a filter.
            </p>
            <button
                type="button"
                onClick={onReset}
                className="mt-8 inline-flex h-11 items-center rounded-sm border border-gold/45 px-7 text-xs tracking-[0.18em] text-champagne uppercase hover:bg-gold/10"
            >
                Clear filters
            </button>
        </div>
    );
}

function Pagination({ links }: { links: PageLink[] }) {
    if (links.length <= 3) return null;

    return (
        <nav
            aria-label="Pagination"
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
