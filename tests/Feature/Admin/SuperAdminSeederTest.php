<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The account that lets the first person in.
 *
 * On the live host there is no terminal to run `qadi:admin` in — the
 * client uploads files and runs one seeder from a panel — so this is the
 * only way into the back office there, and it has to work on a database
 * with nothing in it.
 */
class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'owner@example.test';

    protected function setUp(): void
    {
        parent::setUp();

        // The seeder reads config, not env, because `config:cache` on the
        // live host turns every env() call into null — so this is the knob
        // a test has to turn too.
        config()->set('qadi.super_admin.email', self::EMAIL);
        config()->set('qadi.super_admin.password', null);
    }

    public function test_it_creates_a_super_admin_who_can_open_the_panel(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $owner = User::firstWhere('email', self::EMAIL);

        $this->assertNotNull($owner);
        $this->assertTrue($owner->isSuperAdmin());
        // An unverified address is refused at the login screen, and there
        // is no inbox on a fresh install to click a link in.
        $this->assertNotNull($owner->email_verified_at);
        $this->assertTrue($owner->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_the_generated_password_is_not_a_known_string(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $owner = User::firstWhere('email', self::EMAIL);

        // No default password lives in this repository. If one ever does,
        // it is the shop's front door written into a public git history.
        foreach (['password', 'secret', '12345678', self::EMAIL, 'qadi'] as $guess) {
            $this->assertFalse(
                Hash::check($guess, $owner->password),
                "The seeded password must not be [{$guess}].",
            );
        }
    }

    public function test_running_it_again_promotes_rather_than_resets(): void
    {
        $existing = User::factory()->create([
            'email' => self::EMAIL,
            'password' => Hash::make('the-password-they-already-use'),
        ]);

        $this->seed(SuperAdminSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $existing->refresh();

        $this->assertSame(1, User::query()->where('email', self::EMAIL)->count());
        $this->assertTrue($existing->isSuperAdmin());
        // Promoting an account somebody already signs in with must not
        // change the password out from under them.
        $this->assertTrue(Hash::check('the-password-they-already-use', $existing->password));
    }

    public function test_it_refuses_a_blank_address_rather_than_making_an_account(): void
    {
        config()->set('qadi.super_admin.email', '');

        $this->seed(SuperAdminSeeder::class);

        // `QADI_SUPER_ADMIN_EMAIL=` in a .env file is an empty string, not
        // an absent value, so the config default is never reached. An
        // account with no address is one the login screen cannot match.
        $this->assertSame(0, User::query()->count());
    }

    public function test_it_honours_a_password_from_the_environment(): void
    {
        config()->set('qadi.super_admin.password', 'a-very-long-chosen-password');

        $this->seed(SuperAdminSeeder::class);

        $owner = User::firstWhere('email', self::EMAIL);

        $this->assertTrue(Hash::check('a-very-long-chosen-password', $owner->password));
    }
}
