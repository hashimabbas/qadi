<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PanelArea;

class OccasionPolicy extends PanelPolicy
{
    protected function area(): PanelArea
    {
        return PanelArea::Occasions;
    }
}
