<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The country code is the whole subject. A WhatsApp link built without one
 * does not fail — it opens a chat with nobody — so no error reaches the
 * client and nothing in a green suite notices. The admin field takes the
 * number the way Egypt writes it, which is the shape that breaks.
 */
class SettingsWhatsAppNumberTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function numbers(): array
    {
        return [
            'the local shape staff actually type' => ['01000465388', '201000465388'],
            'spaced the way it is read aloud' => ['0100 046 5388', '201000465388'],
            'already international' => ['+20 100 046 5388', '201000465388'],
            'the 00 spelling of the plus' => ['00201000465388', '201000465388'],
            'another country code is left alone' => ['+249960754111', '249960754111'],
            'unset stays empty so the button is hidden' => ['', ''],
        ];
    }

    #[DataProvider('numbers')]
    public function test_a_number_reaches_whatsapp_with_its_country_code(string $typed, string $expected): void
    {
        Settings::put(['whatsapp_number' => $typed]);

        $this->assertSame($expected, Settings::whatsappNumber());
    }
}
