<?php

namespace Modules\CmsPanel\Support;

/**
 * What an action of the classic admin answered.
 */
final readonly class ClassicResult
{
    public function __construct(
        public bool $successful,
        public ?string $message = null,
        public ?string $url = null,
    ) {}
}
