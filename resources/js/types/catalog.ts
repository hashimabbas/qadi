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
    /**
     * What the picture shows: the bare bottle, the bottle in its gift
     * box, or the spare slot. Present on the product page's gallery,
     * absent on the lean card image.
     */
    kind?: 'bottle' | 'box' | 'extra';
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
    /** The boxed price of the same size, or null when sold bare only. */
    boxPrice: Money | null;
    hasMultipleSizes: boolean;
    sizes: number[];
    inStock: boolean;
    image: ProductImage | null;
}

export interface PyramidNote {
    slug: string;
    name: string;

    /** Null until staff upload a picture of the raw material. */
    image: { thumb: string; card: string } | null;
}

export interface PyramidTier {
    layer: string;
    label: string;
    notes: PyramidNote[];
}

export interface Variant {
    id: number;
    sku: string;
    sizeMl: number;
    sizeLabel: string;
    price: Money;
    compareAtPrice: Money | null;
    discountPercentage: number | null;
    /** Null when this size has no gift box — show no box choice at all. */
    boxPrice: Money | null;
    /** What the box adds to the bare price, for the "+ EGP 300" hint. */
    boxSurcharge: Money | null;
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
    /** Boxed and bare are separate lines, at separate prices. */
    withBox: boolean;
    /** Translated server-side; null on a bare line. */
    boxLabel: string | null;
    product: { slug: string; name: string; image: string | null };
    variant: {
        id: number;
        sku: string;
        sizeLabel: string;
        /** What this line is charged per bottle — boxed when boxed. */
        price: Money;
        /** The bare price, so the bag can show what the box added. */
        basePrice: Money;
    };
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

/**
 * Somewhere the shop delivers: an Egyptian governorate, or a whole country
 * at one flat rate. `country` is what the select groups by — Sudan read as
 * a governorate when the list was ungrouped.
 */
export interface ShippingDestination {
    code: string;
    name: string;
    country: string;
    countryName: string;
    fee: string;
    deliveryWindow: string;
}

/* ---------------------------------------------------------------- */
/* Checkout and orders                                               */
/* ---------------------------------------------------------------- */

export interface PaymentMethodOption {
    value: string;
    label: string;
}

/** The contact page's topic picker, labelled by the server in the reader's language. */
export interface ContactTopicOption {
    value: string;
    label: string;
}

/**
 * The ways to reach the shop that the client has actually filled in.
 * Each one is null until there is something to print.
 */
export interface ContactReach {
    email: string | null;
    phone: string | null;
    whatsapp: string | null;
}

export interface OrderLine {
    name: string;
    sizeLabel: string;
    withBox: boolean;
    /** Translated server-side; null on a bare line. */
    boxLabel: string | null;
    quantity: number;
    unitPrice: Money;
    lineTotal: Money;
}

/**
 * The bank details and the prefilled WhatsApp link, present only on a
 * bank-transfer order. `whatsappUrl` is null when the client has not
 * given a number yet — the page then shows the account without a button.
 */
export interface OrderTransfer {
    bank: {
        name: string;
        accountName: string;
        accountNumber: string;
        iban: string;
    };
    whatsappUrl: string | null;
    message: string;
}

/**
 * An order as one row on `/orders/track`.
 *
 * Thinner than `Order` on purpose: the lookup finds orders from a phone
 * number alone, so the list carries nothing that is not needed to tell
 * one of your own orders from another. The address and the bottles are
 * on the order's own page.
 */
export interface OrderSummary {
    number: string;
    /** Formatted server-side, like money — see `OrderSummaryResource`. */
    placedOn: string;
    status: { value: string; label: string };
    payment: { methodLabel: string; status: string; statusLabel: string };
    total: Money;
    itemCount: number;
}

export interface Order {
    number: string;
    placedAt: string;
    status: { value: string; label: string };
    payment: {
        method: string;
        methodLabel: string;
        status: string;
        statusLabel: string;
        dueAt: string | null;
        reference: string | null;
    };
    customer: { name: string; phone: string; email: string | null };
    delivery: {
        governorate: string;
        city: string;
        street: string;
        notes: string | null;
        window: string;
    };
    items: OrderLine[];
    totals: { subtotal: Money; shipping: Money; total: Money };
    transfer?: OrderTransfer;
}
