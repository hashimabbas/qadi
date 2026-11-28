import { usePage } from '@inertiajs/react';

/**
 * The storefront's words, and which language it is speaking.
 *
 * Both arrive as shared Inertia props: `translations` is the whole
 * `lang/{locale}/storefront.php` group, `locale` says what to put in
 * front of a link. Pages ask for strings by key and never hold English
 * of their own.
 */
export interface LocaleOption {
    code: string;
    prefix: string;
    label: string;
}

export interface LocaleProp {
    current: string;
    direction: 'rtl' | 'ltr';
    /** '' for English, which owns the root, and '/ar' for Arabic. */
    prefix: string;
    supported: LocaleOption[];
}

type Translations = Record<string, unknown>;

interface SharedProps {
    locale: LocaleProp;
    translations: Translations;
    [key: string]: unknown;
}

/** Walks `shop.sort.newest` down the shared object. */
function lookup(translations: Translations, key: string): string | undefined {
    const value = key
        .split('.')
        .reduce<unknown>(
            (carry, part) =>
                carry && typeof carry === 'object'
                    ? (carry as Record<string, unknown>)[part]
                    : undefined,
            translations,
        );

    return typeof value === 'string' ? value : undefined;
}

/**
 * Laravel's own `:name` placeholders, filled here rather than by string
 * concatenation in the page — word order differs between the two
 * languages, and a sentence glued together in JSX cannot be reordered
 * by a translator.
 */
function fill(line: string, replace?: Record<string, string | number>): string {
    if (!replace) return line;

    return Object.entries(replace).reduce(
        (carry, [key, value]) => carry.replaceAll(`:${key}`, String(value)),
        line,
    );
}

/**
 * Picks the right form of a pluralised line.
 *
 * Laravel writes them `one|other`, and Arabic uses four forms, so the
 * count decides which segment to read. Arabic's dual (2) and its small
 * plural (3–10) are genuinely different words, which is why this is not
 * a simple `n === 1` check.
 */
function choose(line: string, count: number, locale: string): string {
    const forms = line.split('|');

    if (forms.length === 1) return line;

    if (locale === 'ar' && forms.length === 4) {
        if (count === 1) return forms[0];
        if (count === 2) return forms[1];
        if (count % 100 >= 3 && count % 100 <= 10) return forms[2];

        return forms[3];
    }

    return count === 1 ? forms[0] : forms[forms.length - 1];
}

export function useLocale(): LocaleProp {
    return usePage<SharedProps>().props.locale;
}

export function useTranslations() {
    const page = usePage<SharedProps>().props;

    /** A line by key; the key itself when it is missing, so it shows up. */
    const t = (
        key: string,
        replace?: Record<string, string | number>,
    ): string => fill(lookup(page.translations, key) ?? key, replace);

    const choice = (
        key: string,
        count: number,
        replace?: Record<string, string | number>,
    ): string =>
        fill(
            choose(
                lookup(page.translations, key) ?? key,
                count,
                page.locale.current,
            ),
            { count, ...replace },
        );

    /**
     * A storefront path in the language being read: `/shop` in English,
     * `/ar/shop` in Arabic. Every internal link goes through this — a
     * bare href would silently drop an Arabic reader back into English
     * on the next page.
     */
    const url = (path: string): string => {
        const clean = path.startsWith('/') ? path : `/${path}`;

        if (page.locale.prefix === '') return clean;

        return clean === '/' ? page.locale.prefix : page.locale.prefix + clean;
    };

    return { t, choice, url, locale: page.locale };
}
