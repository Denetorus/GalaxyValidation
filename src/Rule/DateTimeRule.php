<?php
declare(strict_types=1);

namespace Galaxy\Validation\Rule;

use DateTimeImmutable;
use Galaxy\Date\GDate;

readonly class DateTimeRule extends ScalarRule
{

    public const string TYPE = 'datetime';

    protected function normalizeRuleOptions(array $options): array
    {

        if ($options !== []) {
            GDate::toDateTimeImmutable(null, $options);
        }
        return $options;

    }

    protected function validateInputValue(mixed $value): array
    {

        if ($value instanceof DateTimeImmutable) {
            return [null, $value];
        }
        if ($this->strict || !is_string($value) || $this->options === []) {
            return ['type_mismatch', null];
        }

        $result = GDate::toDateTimeImmutable($value, $this->options);
        return [$result->reason, $result->isValid() ? $result->value() : null];

    }

}
