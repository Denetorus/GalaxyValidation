<?php
declare(strict_types=1);

namespace Galaxy\Validation\Rule;

use Galaxy\Validation\ValidationRuleInterface;
use Galaxy\Validation\ValidationError;
use InvalidArgumentException;

abstract readonly class ScalarRule implements ValidationRuleInterface
{

    public const string TYPE = '';
    public array $options;

    public function __construct(public bool $strict = true, array $options = [])
    {
        $this->options = $this->normalizeRuleOptions($options);
    }

    protected function normalizeRuleOptions(array $options): array
    {
        if ($options !== []) {
            throw new InvalidArgumentException('Validation options are not supported for this rule.');
        }
        return [];
    }

    abstract protected function validateInputValue(mixed $value): array;

    protected function validateValueConstraints(mixed $value): array
    {
        return [null, $value];
    }

    /** @return array{0: list<ValidationError>, 1: mixed} */
    public function validate(mixed $value): array
    {

        [$reason, $normalized] = $this->validateInputValue($value);
        if ($reason === null) {
            [$reason, $normalized] = $this->validateValueConstraints($normalized);
        }
        return $reason === null ? [[], $normalized] : [[new ValidationError($reason, static::TYPE)], null];

    }

}
