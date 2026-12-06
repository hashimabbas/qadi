<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\WhatsApp;
use Tests\TestCase;

class WhatsAppTest extends TestCase
{
    /**
     * The host is the whole point of this class. `wa.me` was correct and
     * still failed: a connection that filters shorteners returns
     * `dnsNotFound` for it while `whatsapp.com` resolves. Pin the host so
     * nobody shortens it back for tidiness.
     */
    public function test_the_link_uses_the_long_host_not_the_shortener(): void
    {
        $url = WhatsApp::link('201000000000');

        $this->assertSame('https://api.whatsapp.com/send?phone=201000000000', $url);
        $this->assertStringNotContainsString('wa.me', $url);
    }

    public function test_a_message_is_url_encoded_into_the_text_parameter(): void
    {
        $url = WhatsApp::link('201000000000', 'Order QD-1 — EGP 2,150');

        $this->assertSame(
            'https://api.whatsapp.com/send?phone=201000000000'
                .'&text=Order%20QD-1%20%E2%80%94%20EGP%202%2C150',
            $url,
        );
    }

    /** An empty draft is worse than no draft, so `text=` is left off. */
    public function test_an_empty_message_leaves_the_parameter_off(): void
    {
        $this->assertStringNotContainsString('text=', WhatsApp::link('201000000000'));
    }
}
