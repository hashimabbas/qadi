<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The order confirmation, sent only when an email was given.
 *
 * Email is optional at checkout, so this is a courtesy and never the
 * only copy of an order: the confirmation page has to stand on its own.
 */
class OrderPlaced extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Order $order)
    {
        // The queue runs with the application's default locale, not the
        // one the customer was reading, so the order carries its own.
        $this->locale($order->locale);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('orders.mail.subject', ['number' => $this->order->number]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.order-placed',
            with: ['order' => $this->order->loadMissing(['items', 'governorate'])],
        );
    }
}
