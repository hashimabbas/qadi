<?php

declare(strict_types=1);

/*
 * Server-side strings for the contact page: the topic labels (which are
 * also read in English in the admin), the consent line, the validation
 * messages and the confirmation toast.
 *
 * The page's own copy — headings, labels, placeholders — lives in
 * `storefront.php` with the rest of what React reads.
 */
return [
    'topics' => [
        'order' => 'An order I have placed',
        'fragrance' => 'A fragrance',
        'wholesale' => 'Stocking QADI',
        'other' => 'Something else',
    ],

    'consent' => 'I agree to QADI keeping these details in order to answer me, as described in the Privacy Policy.',

    'sent' => 'Thank you — your message has reached us. We answer on WhatsApp, usually the same day.',

    'errors' => [
        'accept_terms' => 'Please agree before sending, so we may keep your details long enough to answer.',
    ],
];
