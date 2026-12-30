<?php

namespace Modules\CmsPanel\Forms\Components;

use Filament\Forms\Components\Toggle;
use Modules\CmsPanel\Forms\StateCasts\StatusStateCast;

/**
 * A switch for the 1/2 columns of this CMS. Like a check box, it posts nothing when it is off.
 */
class StatusToggle extends Toggle
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->inline(false);
    }

    public function getDefaultStateCasts(): array
    {
        // Before Filament's own, which takes the 2 of "disabled" for true.
        return [new StatusStateCast, ...parent::getDefaultStateCasts()];
    }
}
