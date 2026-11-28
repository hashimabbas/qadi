<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Models\ContactMessage;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

/**
 * What a staff member may do with a message.
 *
 * Shared by the table row and the record page so the two cannot drift.
 * Answering happens on WhatsApp or by email — outside this system — so
 * the actions here open those, and then record that a named person dealt
 * with it. Nothing marks a message answered on its own.
 */
class ContactMessageActions
{
    /** @return array<int, Action> */
    public static function all(): array
    {
        return [
            self::reply(),
            self::markHandled(),
            self::reopen(),
            DeleteAction::make()
                ->label('Delete')
                // Spam, and nothing else. A real message is kept, handled.
                ->modalDescription('For spam. A real message should be marked handled instead, so the record survives.'),
        ];
    }

    /**
     * Opens WhatsApp on the customer's own number.
     *
     * A manager retyping a number into their phone is how the wrong
     * person gets answered.
     */
    public static function reply(): Action
    {
        return Action::make('reply')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (ContactMessage $record): string => $record->whatsappUrl())
            ->openUrlInNewTab();
    }

    /**
     * Somebody has dealt with it. A person says so, and the record keeps
     * which person — the same rule the order queue follows.
     */
    public static function markHandled(): Action
    {
        return Action::make('markHandled')
            ->label('Mark handled')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('primary')
            ->visible(fn (ContactMessage $record): bool => ! $record->isHandled())
            ->schema([
                Textarea::make('staff_note')
                    ->label('Note')
                    ->helperText('What was said or promised, for whoever picks up the next call.')
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->action(function (ContactMessage $record, array $data): void {
                /** @var User $staff */
                $staff = auth()->user();

                $record->update([
                    'handled_at' => now(),
                    'handled_by' => $staff->id,
                    // Keep the existing note when the box is left empty,
                    // so reopening and handling again cannot erase it.
                    'staff_note' => $data['staff_note'] ?: $record->staff_note,
                ]);
            })
            ->successNotificationTitle('Marked handled.');
    }

    /** It was not finished after all. The note stays; the queue takes it back. */
    public static function reopen(): Action
    {
        return Action::make('reopen')
            ->label('Reopen')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (ContactMessage $record): bool => $record->isHandled())
            ->requiresConfirmation()
            ->action(fn (ContactMessage $record) => $record->update([
                'handled_at' => null,
                'handled_by' => null,
            ]))
            ->successNotificationTitle('Back in the queue.');
    }
}
