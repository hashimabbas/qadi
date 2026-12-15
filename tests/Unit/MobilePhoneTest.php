<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Rules\MobilePhone;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The shapes a number actually arrives in, and the one it is stored as.
 *
 * The rule this replaced accepted Egyptian mobiles and nothing else, which
 * is a sales policy written into a regex: a Sudanese customer of a Sudanese
 * house could not finish a checkout. What is refused here is a number that
 * cannot be dialled, never a number from elsewhere.
 */
class MobilePhoneTest extends TestCase
{
    /** @return array<string, array{string, ?string}> */
    public static function numbers(): array
    {
        return [
            // Egypt keeps the shape Egypt writes: it is what the courier
            // reads off the sheet and what staff type into the search box.
            'local' => ['01012345678', '01012345678'],
            'spaced' => ['0101 234 5678', '01012345678'],
            'dashed' => ['0101-234-5678', '01012345678'],
            'with the country code' => ['+20 101 234 5678', '01012345678'],
            'with the 00 spelling of it' => ['00201012345678', '01012345678'],
            'without the trunk zero' => ['1012345678', '01012345678'],
            'the other three networks' => ['01112345678', '01112345678'],
            'the fourth' => ['01512345678', '01512345678'],

            // Anywhere else keeps its country code, because that is the
            // only thing that makes it dialable.
            'sudan' => ['+249912345678', '+249912345678'],
            'sudan, spaced, 00' => ['00249 91 234 5678', '+249912345678'],
            'the gulf, where many customers work' => ['+971501234567', '+971501234567'],

            // Refused: not foreign, undialable.
            'an egyptian landline' => ['0223456789', null],
            'a sudanese number with no code' => ['0912345678', null],
            'too short to be anyones number' => ['12345', null],
            'sixteen digits, one past E.164' => ['+1234567890123456', null],
            'nothing at all' => ['', null],
            'letters' => ['call me', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_a_number_normalises_to_one_stored_shape(string $typed, ?string $stored): void
    {
        $this->assertSame($stored, MobilePhone::normalise($typed));
    }

    /**
     * Whatever the stored shape, a dialling string carries a country code.
     * This is what the admin's WhatsApp button is built from, and a link
     * missing the code opens a chat with nobody rather than failing.
     */
    public function test_a_stored_number_dials_with_its_country_code(): void
    {
        $this->assertSame('201012345678', MobilePhone::dialled('01012345678'));
        $this->assertSame('249912345678', MobilePhone::dialled('+249912345678'));
    }
}
