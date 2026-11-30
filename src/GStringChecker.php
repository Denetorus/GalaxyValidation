<?php
declare(strict_types=1);

namespace Galaxy\Validation;

use InvalidArgumentException;

final class GStringChecker
{

    private function __construct()
    {
    }

    public static function isIntegerString(mixed $value): bool
    {
        return self::matchesPattern($value, '/\A[+-]?[0-9]+\z/D');
    }

    public static function isFloatString(mixed $value): bool
    {
        return self::matchesPattern($value, '/\A[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?\z/D');
    }

    public static function isBooleanString(mixed $value): bool
    {

        return is_string($value) && (
            $value === '0' || $value === '1'
            || strcasecmp($value, 'true') === 0 || strcasecmp($value, 'false') === 0
        );

    }

    public static function hasOnlyAsciiLetters(mixed $value): bool
    {
        return self::matchesPattern($value, '/\A[A-Za-z]+\z/D');
    }

    public static function hasAsciiControlCharacters(mixed $value): bool
    {
        return self::matchesPattern($value, '/[\x00-\x1f\x7f]/');
    }

    public static function isValidHttpHeaderName(mixed $value): bool
    {
        return self::matchesPattern($value, '/\A[!#$%&\x27*+.^_`|~0-9A-Za-z-]+\z/D');
    }

    public static function isValidHttpHeaderValue(mixed $value): bool
    {
        return is_string($value) && !self::matchesPattern($value, '/[\x00-\x08\x0a-\x1f\x7f]/');
    }

    public static function isValidEmailAddress(mixed $value): bool
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isValidUrl(mixed $value): bool
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    public static function isUuidV4(mixed $value): bool
    {
        return self::matchesPattern($value, '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/iD');
    }

    public static function matchesPattern(mixed $value, string $pattern): bool
    {

        if (!is_string($value)) {
            return false;
        }

        $matched = @preg_match($pattern, $value);
        if ($matched === false) {
            throw new InvalidArgumentException('The regular expression could not be evaluated.');
        }
        return $matched === 1;

    }

}