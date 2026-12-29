<?php

namespace Modules\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Throwable;

/**
 * Applied to the hidden `website_url` field. Bots fill it in or post too quickly.
 */
class Honeypot implements DataAwareRule, ValidationRule
{
    public const MIN_SECONDS = 3;

    public const MAX_SECONDS = 7200;

    /**
     * Run even when the field is absent or empty.
     */
    public bool $implicit = true;

    /** @var array<string, mixed> */
    protected array $data = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! empty($value)) {
            $fail(trans('core::core.messages.form_expired'));

            return;
        }

        try {
            $issuedAt = (int) decrypt((string) ($this->data['form_ts'] ?? ''));
        } catch (Throwable) {
            $fail(trans('core::core.messages.form_expired'));

            return;
        }

        $age = now()->getTimestamp() - $issuedAt;
        if ($age < self::MIN_SECONDS || $age > self::MAX_SECONDS) {
            $fail(trans('core::core.messages.form_expired'));
        }
    }
}
