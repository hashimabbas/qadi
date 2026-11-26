/** Shapes shared by the storefront pages, mirroring the API resources. */

export interface Money {
    amount: string;
    formatted: string;
}

export interface Taxonomy {
    slug: string;
    name: string;
}

export interface GenderBadge {
    value: string;
    label: string;
}

export interface ProductImage {
    thumb: string;
    card: string;
    full?: string;
}

export interface ProductCard {
    slug: string;
    name: string;
    tagline: string | null;
    family?: Taxonomy;
    gender: GenderBadge;
    price: Money | null;
    compareAtPrice: Money | null;
    discountPercentage: number | null;
    hasMultipleSizes: boolean;
    sizes: number[];
    inStock: boolean;
    image: ProductImage | null;
}

export interface PyramidTier {
    layer: string;
    label: string;
    notes: string[];
}

export interface Variant {
    id: number;
    sku: string;
    sizeMl: number;
    sizeLabel: string;
    price: Money;
    compareAtPrice: Money | null;
    discountPercentage: number | null;
    inStock: boolean;
    isLowStock: boolean;
    isDefault: boolean;
}

export interface ProductDetail {
    slug: string;
    name: string;
    tagline: string | null;
    description: string | null;
    story: string | null;
    family: Taxonomy | null;
    gender: GenderBadge;
    occasions: Taxonomy[];
    pyramid: PyramidTier[];
    variants: Variant[];
    gallery: ProductImage[];
    banner: string | null;
    seo: { title: string; description: string | null };
}

export interface ShopFilters {
    q: string | null;
    family: string | null;
    occasion: string | null;
    gender: string | null;
    min: number | null;
    max: number | null;
    inStock: boolean;
    sort: string;
}

export interface ShopOptions {
    families: Taxonomy[];
    occasions: Taxonomy[];
    genders: GenderBadge[];
    priceRange: {
        min: number;
        max: number;
        minFormatted: string;
        maxFormatted: string;
    };
    sorts: string[];
}

/** One numbered entry in the pager. `label` may contain HTML entities. */
export interface PageLink {
    url: string | null;
    label: string;
    page: number | null;
    active: boolean;
}

/**
 * Laravel's paginated resource envelope.
 *
 * Note the two different `links`: the top-level one is an object of
 * first/last/prev/next URLs, while the numbered page buttons live at
 * `meta.links`. Mixing them up is easy and only shows up in the browser.
 */
export interface Paginated<T> {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        per_page: number;
        path: string;
        total: number;
        links: PageLink[];
    };
}

/* ---------------------------------------------------------------- */
/* The bag                                                           */
/* ---------------------------------------------------------------- */

export interface CartLine {
    id: number;
    quantity: number;
    product: { slug: string; name: string; image: string | null };
    variant: { id: number; sku: string; sizeLabel: string; price: Money };
    lineTotal: Money;
    /** Null when the shop accepts backorders, so there is no ceiling. */
    availableQuantity: number | null;
    isFullyAvailable: boolean;
}

export interface CartTotals {
    subtotal: Money;
    /** Null until a governorate is chosen — not the same as free. */
    shipping: Money | null;
    total: Money;
}

export interface Cart {
    items: CartLine[];
    totalQuantity: number;
    isEmpty: boolean;
    governorate: {
        code: string;
        name: string;
        deliveryWindow: string;
    } | null;
    totals: CartTotals;
    maxPerLine: number;
}

export interface GovernorateOption {
    code: string;
    name: string;
    fee: string;
    deliveryWindow: string;
}
