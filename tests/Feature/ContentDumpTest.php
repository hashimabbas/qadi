<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The export that goes to the live host carries no customer's record.
 *
 * This is the one command whose mistake is unrecoverable in the ordinary
 * sense: a dev machine's test orders imported into a live shop are twelve
 * sales that never happened, sitting in the client's own admin panel, and
 * `Order::nextNumber()` counts from the last id — so the shop's first real
 * order would be numbered QD-10013 and nothing would ever say why.
 *
 * Reading the command is not evidence. These tests read the file.
 */
class ContentDumpTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/dump');
        File::deleteDirectory($this->directory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function dump(): string
    {
        $this->artisan('qadi:content-dump', ['--path' => $this->directory])
            ->assertSuccessful();

        $files = File::files($this->directory);

        $this->assertCount(1, $files, 'The command wrote no file.');

        return (string) File::get($files[0]->getPathname());
    }

    public function test_the_catalogue_is_carried(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['sku' => 'QD-TEST-50']);
        Governorate::factory()->create(['code' => 'cairo']);

        $sql = $this->dump();

        $this->assertStringContainsString('INSERT INTO `products`', $sql);
        $this->assertStringContainsString('QD-TEST-50', $sql);
        // The rates as the shop edits them, not as the seeder wrote them.
        $this->assertStringContainsString('INSERT INTO `governorates`', $sql);
    }

    /** The whole point of the command. */
    public function test_no_order_reaches_the_file(): void
    {
        $order = Order::factory()->create([
            'customer_name' => 'Zeinab Mahmoud',
            'customer_phone' => '01099887766',
        ]);

        $sql = $this->dump();

        $this->assertStringNotContainsString('INSERT INTO `orders`', $sql);
        $this->assertStringNotContainsString('INSERT INTO `order_items`', $sql);
        $this->assertStringNotContainsString($order->number, $sql);
        $this->assertStringNotContainsString('Zeinab Mahmoud', $sql);
        $this->assertStringNotContainsString('01099887766', $sql);
    }

    /** Nor anything else a person left behind. */
    public function test_no_message_cart_or_account_reaches_the_file(): void
    {
        ContactMessage::factory()->create([
            'name' => 'Tarek Fouad',
            'phone' => '01122334455',
        ]);

        $this->post('/cart', [
            'variant' => ProductVariant::factory()->for(Product::factory())->create([
                'stock_quantity' => 3,
                'is_active' => true,
            ])->id,
        ]);

        $sql = $this->dump();

        foreach (['contact_messages', 'carts', 'cart_items', 'users', 'sessions'] as $table) {
            $this->assertStringNotContainsString('INSERT INTO `'.$table.'`', $sql);
        }

        $this->assertStringNotContainsString('Tarek Fouad', $sql);
    }

    /**
     * A table nobody has classified stops the export.
     *
     * Without this the command ages badly in exactly one direction: a
     * table added next year holds customer records, nobody remembers this
     * file, and the export quietly leaves it out — or worse, a later hand
     * adds it to the wrong list. Refusing is the only safe default.
     */
    public function test_an_unknown_table_stops_the_export(): void
    {
        Schema::create('loyalty_points', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_phone');
        });

        $this->artisan('qadi:content-dump', ['--path' => $this->directory])
            ->expectsOutputToContain('loyalty_points')
            ->assertFailed();

        $this->assertFalse(File::exists($this->directory), 'A refused export still wrote a file.');

        Schema::drop('loyalty_points');
    }

    /** Twice over the same host database must not double the catalogue. */
    public function test_each_table_is_emptied_before_it_is_filled(): void
    {
        Product::factory()->create();

        $sql = $this->dump();

        $this->assertStringContainsString('DELETE FROM `products`;', $sql);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS = 0;', $sql);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS = 1;', $sql);
    }
}
