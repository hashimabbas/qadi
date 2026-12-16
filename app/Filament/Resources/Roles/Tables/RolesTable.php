<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Role')
                    ->searchable()
                    ->sortable(),

                // How many people this role would affect, so nobody edits
                // "staff" without knowing it is nine people's access.
                TextColumn::make('users_count')
                    ->label('People')
                    ->counts('users')
                    ->alignCenter(),

                TextColumn::make('permissions_count')
                    ->label('Screens')
                    ->counts('permissions')
                    ->alignCenter(),
            ])
            ->recordActions([
                EditAction::make(),
                // RolePolicy refuses this for the three shipped roles and
                // for any role somebody is still wearing.
                DeleteAction::make(),
            ]);
    }
}
