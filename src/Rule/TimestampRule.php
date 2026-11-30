<?php
declare(strict_types=1);

namespace Galaxy\Validation\Rule;

use Galaxy\Date\GDate;

readonly class TimestampRule extends ScalarRule
{

    public const string TYPE = 'timestamp';

    protected function normalizeRuleOptions(array $options): array
    {

        if ($options !== []) {
            GDate::toDateTimeImmutable(null, $options);
        }
        return $options;

    }

    protected function validateInputValue(mixed $value): array
    {

        if (is_int($value)) {
            return [null, $value];
        }
        if ($this->strict || !is_string($value) || $this->options === []) {
            return ['type_mismatch', null];
        }

        $result = GDate::toTimestamp($value, $this->options);
        return [$result->reason, $result->isValid() ? $result->value() : null];

    }

}
