<?php

namespace Modules\CmsPanel\Forms\StateCasts;

use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

/**
 * Reads the 1/2 of a stored record, and the true/false of a switch.
 */
class StatusStateCast implements StateCast
{
    public function get(mixed $state): bool
    {
        return (bool) $state;
    }

    public function set(mixed $state): bool
    {
        return $state == config('core.enabled');
    }
}
