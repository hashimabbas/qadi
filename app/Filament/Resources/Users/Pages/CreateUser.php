<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * An account made here is verified by the person making it.
     *
     * The panel refuses an unverified address (User::canAccessPanel), and
     * nothing in this application emails a verification link to a member
     * of staff. Left out, every account created on this screen would be
     * handed over with a password that the login screen rejects for a
     * reason it does not give.
     *
     * After the record and not in `mutateFormDataBeforeCreate`: `User`
     * declares `name`, `email` and `password` fillable and nothing else,
     * so a fourth key put into that array is dropped on the way in
     * without a word. See docs/TRAPS.md.
     */
    protected function afterCreate(): void
    {
        $user = $this->record;

        // Filament types the record as a bare Model; the resource's model
        // is User, so this narrows rather than guards.
        if ($user instanceof User) {
            $user->markEmailAsVerified();
        }
    }
}
