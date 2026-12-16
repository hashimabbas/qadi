<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\PanelArea;
use App\Support\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use UnitEnum;

/**
 * The shop's own details: the bank account a customer transfers to, the
 * WhatsApp number that receives the notice, and how long an unpaid
 * transfer may hold stock.
 *
 * These change without a developer, which is why they are rows and not
 * config. See DECISIONS.md 15.
 */
class ShopSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $navigationLabel = 'Payment settings';

    protected static ?string $title = 'Payment settings';

    // Last in Sales: the two lists above it are worked daily, this page
    // is opened when the client changes a fact.
    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.shop-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    /**
     * Who may open it at all.
     *
     * A Page has no model and therefore no policy, so the check that
     * every resource gets from one is written here by hand. Without it
     * the sidebar entry obeys nobody and /admin/shop-settings is open to
     * anyone who can reach the panel — the bank account included.
     */
    public static function canAccess(): bool
    {
        return Auth::user()?->can(PanelArea::PaymentSettings->viewPermission()) === true;
    }

    /** Reading the bank account and changing it are two different grants. */
    private static function canChange(): bool
    {
        return Auth::user()?->can(PanelArea::PaymentSettings->managePermission()) === true;
    }

    public function mount(): void
    {
        $this->schema()->fill(Settings::all());
    }

    /**
     * The page's one schema, by name.
     *
     * `$this->form` works through Filament's magic property, but only at
     * runtime — this is the same object with a type on it.
     */
    private function schema(): Schema
    {
        $schema = $this->getSchema('form');

        if ($schema === null) {
            throw new RuntimeException('The settings form has not been built.');
        }

        return $schema;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Bank transfer')
                    ->description('Shown to the customer at checkout. Until an account number is here, bank transfer is not offered at all — half a transfer screen is worse than none.')
                    ->schema([
                        TextInput::make('bank_name')->label('Bank'),
                        TextInput::make('bank_account_name')->label('Account name'),
                        TextInput::make('bank_account_number')->label('Account number'),
                        TextInput::make('bank_iban')->label('IBAN')->helperText('Optional.'),
                    ]),

                Section::make('WhatsApp')
                    ->description('The number that receives payment notices. Any shape is accepted: an Egyptian number typed the local way gets its country code on the way out, so the link opens a real chat.')
                    ->schema([
                        TextInput::make('whatsapp_number')
                            ->label('WhatsApp number')
                            ->placeholder('01000465388')
                            ->helperText('Leave empty and the order page shows the bank details without a WhatsApp button.'),
                    ]),

                Section::make('Contact and legal')
                    ->description('Quoted by the privacy policy and the terms of sale. Left empty, the pages simply leave the contact block out rather than printing a blank.')
                    ->schema([
                        TextInput::make('shop_name')->label('Shop name as it reads in the text'),
                        TextInput::make('contact_email')->label('Contact email')->email(),
                        TextInput::make('contact_phone')->label('Contact phone'),
                        TextInput::make('returns_days')
                            ->label('Days to return an unopened bottle')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(90)
                            // The terms quote this number, so changing it
                            // here keeps the page and the shop in step.
                            ->helperText('The terms of sale quote this.'),
                        TextInput::make('legal_updated')
                            ->label('Legal text last changed on')
                            ->placeholder('2026-11-27')
                            ->helperText('Shown at the top of both pages. Change it when the wording changes, not when the site deploys.'),
                    ]),

                Section::make('Holding stock')
                    ->schema([
                        TextInput::make('payment_hold_hours')
                            ->label('Hold an unpaid transfer for (hours)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(336)
                            ->required()
                            // Stock sits on the shelf unavailable for this
                            // long; an open-ended wait empties the shop.
                            ->helperText('After this, the order is cancelled automatically and its bottles go back on the shelf.'),
                    ]),
            ]);
    }

    public function save(): void
    {
        // The button is hidden without the grant; this is the door behind
        // it. A Livewire method is callable by name from the browser, so
        // hiding the button is presentation, not authorization.
        abort_unless(self::canChange(), 403);

        Settings::put($this->schema()->getState());

        Notification::make()->success()->title('Saved')->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')->label('Save')->submit('save')->visible(self::canChange()),
        ];
    }
}
