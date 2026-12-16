<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')->schema([
                TextInput::make('name')
                    ->label('Name')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('This is the address they sign in with.'),

                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->minLength(12)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    // User casts `password` to `hashed`, so what is typed
                    // is hashed on save. What this guards is the empty
                    // box an editor leaves alone: dehydrated, it would be
                    // saved as the hash of nothing and shut the account out.
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): string => $operation === 'create'
                        ? 'At least 12 characters. Give it to them by hand — nothing is emailed.'
                        : 'Leave empty to keep the password they have.'),
            ])->columns(1),

            Section::make('Access')
                ->description('A role is a list of screens. Edit the list itself under Access → Roles.')
                ->schema([
                    Select::make('roles')
                        ->label('Roles')
                        ->relationship(
                            name: 'roles',
                            titleAttribute: 'name',
                            // A role editor who is not a super-admin must
                            // not be able to hand out super-admin, to
                            // themselves or to anyone: it is the one role
                            // that is past every permission check.
                            modifyQueryUsing: fn (Builder $query): Builder => $query
                                ->when(
                                    ! Auth::user()?->isSuperAdmin(),
                                    fn (Builder $query): Builder => $query->where('name', '!=', User::SUPER_ADMIN_ROLE),
                                )
                                ->orderBy('name'),
                        )
                        ->multiple()
                        ->preload()
                        ->required()
                        // Editing your own roles is how somebody removes
                        // their own access by accident, and how a lone
                        // super-admin demotes the only account that can
                        // put it back.
                        ->disabled(fn (?User $record): bool => $record?->is(Auth::user()) === true)
                        ->helperText(fn (?User $record): string => $record?->is(Auth::user()) === true
                            ? 'You cannot change your own roles. Ask another super-admin.'
                            : 'Without a role, the account is a customer and the panel stays shut.'),
                ]),
        ]);
    }
}
