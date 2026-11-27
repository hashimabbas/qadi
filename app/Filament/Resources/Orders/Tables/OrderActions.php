<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * What a staff member may do to an order.
 *
 * Shared by the table row and the record page so the two cannot drift —
 * a rule that exists on one screen and not the other is how an order
 * gets accepted twice.
 */
class OrderActions
{
    /** @return array<int, Action> */
    public static function all(): array
    {
        return [
            self::acceptPayment(),
            self::rejectPayment(),
            self::advance(),
        ];
    }

    /**
     * The money arrived. A human says so, having looked at the notice in
     * WhatsApp against the account — nothing here checks anything, and
     * nothing automated may ever call this. See DECISIONS.md 15.
     */
    public static function acceptPayment(): Action
    {
        return Action::make('acceptPayment')
            ->label('Payment received')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Order $record): bool => $record->needsPaymentReview())
            ->schema([
                TextInput::make('reference')
                    ->label('Transfer reference')
                    ->helperText('What the bank calls it, so this order can be found again.')
                    ->maxLength(120),
                Textarea::make('note')->label('Note')->rows(2),
            ])
            ->requiresConfirmation()
            ->modalDescription('Confirm only after seeing the amount in the account. This cannot be undone from here.')
            ->action(function (Order $record, array $data, OrderService $orders): void {
                /** @var User $staff */
                $staff = auth()->user();

                $orders->acceptPayment($record, $staff, $data['reference'] ?? null, $data['note'] ?? null);
            });
    }

    /** No money came. The order is cancelled and its stock goes back. */
    public static function rejectPayment(): Action
    {
        return Action::make('rejectPayment')
            ->label('No payment')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Order $record): bool => $record->needsPaymentReview())
            ->schema([
                Textarea::make('note')
                    ->label('What happened')
                    ->rows(2)
                    ->required(),
            ])
            ->requiresConfirmation()
            ->modalDescription('The order is cancelled and the bottles go back on the shelf.')
            ->action(function (Order $record, array $data, OrderService $orders): void {
                /** @var User $staff */
                $staff = auth()->user();

                $orders->rejectPayment($record, $staff, $data['note']);
            });
    }

    /** Moves the order along its one-way track. */
    public static function advance(): Action
    {
        return Action::make('advance')
            ->label('Move on')
            ->icon(Heroicon::OutlinedArrowRight)
            ->visible(fn (Order $record): bool => $record->status->nextStates() !== [])
            ->schema([
                Select::make('status')
                    ->label('Move to')
                    ->options(fn (Order $record): array => collect($record->status->nextStates())
                        ->mapWithKeys(fn (OrderStatus $state) => [$state->value => $state->label()])
                        ->all())
                    ->required(),
            ])
            ->action(function (Order $record, array $data, OrderService $orders): void {
                $orders->advance($record, OrderStatus::from($data['status']));
            });
    }
}
