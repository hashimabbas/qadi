<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New staff account'),
        ];
    }

    /**
     * Staff first, because the customers in this table are not staff.
     *
     * The second tab is not decoration: granting an existing account its
     * first role is exactly how somebody who already shops here becomes
     * an employee, and without this tab the only way to find them is to
     * know their email by heart.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'staff' => Tab::make('Staff')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('roles')),

            'customers' => Tab::make('Customers')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDoesntHave('roles')),

            'all' => Tab::make('All accounts'),
        ];
    }
}
