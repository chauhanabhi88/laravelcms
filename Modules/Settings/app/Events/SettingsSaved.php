<?php

namespace Modules\Settings\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched once per module tab after its settings row has been written.
 *
 * Password-type values are replaced with '***' in both arrays, so listeners never see secrets.
 */
class SettingsSaved implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $old  Decoded settings before the save.
     * @param  array<string, mixed>  $new  Decoded settings after the save.
     */
    public function __construct(
        public string $module,
        public array $old,
        public array $new,
        public ?int $adminId,
    ) {}
}
