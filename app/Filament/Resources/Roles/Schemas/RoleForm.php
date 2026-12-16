<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Schemas;

use App\Enums\PanelArea;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')
                    ->label('Role name')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    // RoleSeeder, qadi:admin and User::ADMIN_ROLES all name
                    // these three. Renaming one here would leave those
                    // pointing at a role that no longer exists, and the
                    // first sign of it would be a locked-out owner.
                    ->disabled(fn (?Role $record): bool => self::isShipped($record))
                    ->helperText(fn (?Role $record): string => self::isShipped($record)
                        ? 'This role ships with the shop and cannot be renamed.'
                        : 'Short and lower case, like `packer` or `catalogue-editor`.'),
            ])->columns(1),

            Section::make('Screens')
                ->description(fn (?Role $record): string => $record?->name === User::SUPER_ADMIN_ROLE
                    // Gate::before in AppServiceProvider answers for this
                    // role before any permission is consulted, so an editor
                    // unticking a box here and expecting it to take
                    // something away would be wrong twice over.
                    ? 'The super-admin is let past every check in the application, so these ticks are a record of intent: unticking one takes nothing away.'
                    : 'Tick a screen to let this role open it. "Change" without "open" does nothing — the screen has to be reachable first.')
                ->schema([
                    CheckboxList::make('permissions')
                        ->hiddenLabel()
                        ->relationship('permissions', 'name')
                        // The relationship would list the table in its own
                        // order under its raw names; these are the panel's
                        // own words, in sidebar order, and they leave out
                        // any row that is not one of the panel's.
                        ->options(fn (): array => self::permissions()['options'])
                        ->descriptions(fn (): array => self::permissions()['descriptions'])
                        ->columns(2)
                        // Column by column, a screen's "open" and "change"
                        // land in different halves of the list. By row they
                        // sit side by side and the list reads as a grid.
                        ->gridDirection('row')
                        ->bulkToggleable()
                        ->searchable(),
                ]),
        ]);
    }

    /** One of the three roles the application itself names. */
    private static function isShipped(?Role $record): bool
    {
        return $record !== null && in_array($record->name, User::ADMIN_ROLES, true);
    }

    /**
     * The permission rows, keyed the way the relationship stores them.
     *
     * Spatie saves related ids, so both the labels and the notes under
     * them have to be hung on ids rather than on permission names — a
     * description keyed by name is simply never shown.
     *
     * @return array{options: array<int, string>, descriptions: array<int, string>}
     */
    private static function permissions(): array
    {
        $ids = Permission::query()->pluck('id', 'name');
        $descriptions = PanelArea::permissionDescriptions();

        $options = [];
        $notes = [];

        foreach (PanelArea::permissionLabels() as $permission => $label) {
            if (! $ids->has($permission)) {
                continue;
            }

            $id = (int) $ids->get($permission);
            $options[$id] = $label;
            $notes[$id] = $descriptions[$permission];
        }

        return ['options' => $options, 'descriptions' => $notes];
    }
}
