<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Links that open a WhatsApp chat.
 *
 * The short host `wa.me` is the one WhatsApp advertises, and it is the one
 * that fails: it is a separate domain from `whatsapp.com`, so a network
 * that filters link shorteners kills it while WhatsApp itself still
 * resolves. That is not theoretical — it is `dnsNotFound` on the client's
 * own connection in Egypt, from a page that was otherwise correct. The
 * long form is the documented endpoint, lives on the same domain as the
 * app, and opens the same chat.
 *
 * The host belongs here and nowhere else. It was written out by hand in
 * three files, which is why fixing it once was not enough.
 */
class WhatsApp
{
    private const ENDPOINT = 'https://api.whatsapp.com/send';

    /**
     * A chat with `$number`, optionally pre-filled with `$text`.
     *
     * `$number` must already be digits only, with a country code and no
     * plus sign — WhatsApp silently refuses anything else. `Settings::
     * whatsappNumber()` hands it over in that shape.
     */
    public static function link(string $number, string $text = ''): string
    {
        $url = self::ENDPOINT.'?phone='.$number;

        // An empty `text` would open the chat with a blank draft rather
        // than no draft, which is worse than leaving the parameter off.
        return $text === ''
            ? $url
            : $url.'&text='.rawurlencode($text);
    }
}
