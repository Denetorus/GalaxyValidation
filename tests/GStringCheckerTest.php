<?php
declare(strict_types=1);

namespace Galaxy\Validation\Tests;

use Galaxy\Validation\Rule\FloatRule;
use Galaxy\Validation\Rule\IntegerRule;
use Galaxy\Validation\Rule\BooleanRule;
use Galaxy\Validation\GStringChecker;
use Galaxy\Validation\GValidator;
use InvalidArgumentException;
use stdClass;
use PHPUnit\Framework\TestCase;

final class GStringCheckerTest extends TestCase
{

    public function testNumericSyntaxDoesNotNormalizeOrCheckMachineRange(): void
    {

        foreach (['0', '+001', '-0', str_repeat('9', 100)] as $value) {
            self::assertTrue(GStringChecker::isIntegerString($value));
        }
        foreach (['1', '-1.25e3', '.75', '1.', '+0.0E-2', '1e9999'] as $value) {
            self::assertTrue(GStringChecker::isFloatString($value));
        }
        foreach (['', ' 1', "1\n", '1.0', '1e2', '--1', '١'] as $value) {
            self::assertFalse(GStringChecker::isIntegerString($value));
        }
        foreach (['', ' 1', "1\n", '.', '1e', 'NaN', 'INF', '0x10', '1,25', '١'] as $value) {
            self::assertFalse(GStringChecker::isFloatString($value));
        }
        self::assertFalse(GValidator::validate('1e9999', new FloatRule(false))->isValid());
        self::assertFalse(GValidator::validate(str_repeat('9', 100), new IntegerRule(false))->isValid());

    }

    public function testNonStringsAreRejectedWithoutConversion(): void
    {

        foreach (['isIntegerString', 'isFloatString', 'isBooleanString', 'isValidEmailAddress', 'isValidUrl', 'isUuidV4',
            'hasOnlyAsciiLetters', 'hasAsciiControlCharacters', 'isValidHttpHeaderName', 'isValidHttpHeaderValue'] as $method) {
            foreach ([null, true, 123, 1.2, [], new stdClass()] as $value) {
                self::assertFalse(GStringChecker::$method($value));
            }
        }
        self::assertFalse(GStringChecker::matchesPattern(123, '/123/'));

    }

    public function testBooleanStringsAndValidatorNormalization(): void
    {

        foreach (['0' => false, '1' => true, 'true' => true, 'TRUE' => true,
            'TrUe' => true, 'false' => false, 'FALSE' => false, 'FaLsE' => false] as $key => $expected) {

            $value = (string) $key;
            self::assertTrue(GStringChecker::isBooleanString($value));
            $result = GValidator::validate($value, new BooleanRule(false));
            self::assertTrue($result->isValid());
            self::assertSame($expected, $result->getNormalizedValue());
            self::assertFalse(GValidator::validate($value, new BooleanRule())->isValid());

        }
        foreach (['', ' true', 'false ', "true\n", 'yes', 'no', '00', '+1', '2', '1.0'] as $value) {

            self::assertFalse(GStringChecker::isBooleanString($value));
            $result = GValidator::validate($value, new BooleanRule(false));
            self::assertFalse($result->isValid());
            self::assertSame('invalid_boolean', $result->errors[0]->reason);

        }

    }

    public function testEmailAndUrlAreSyntaxChecksOnly(): void
    {

        self::assertTrue(GStringChecker::isValidEmailAddress('user+tag@example.com'));
        self::assertFalse(GStringChecker::isValidEmailAddress(' user@example.com'));
        self::assertFalse(GStringChecker::isValidEmailAddress('user@'));
        self::assertFalse(GStringChecker::isValidEmailAddress("user@example.com\n"));
        self::assertTrue(GStringChecker::isValidUrl('https://example.com/path?q=1'));
        self::assertTrue(GStringChecker::isValidUrl('ftp://example.com/file'));
        self::assertFalse(GStringChecker::isValidUrl('/relative'));
        self::assertFalse(GStringChecker::isValidUrl('example.com'));
        self::assertFalse(GStringChecker::isValidUrl(' https://example.com'));
        self::assertFalse(GStringChecker::isValidUrl('javascript:alert(1)'));

    }

    public function testUuidRequiresVersionFourAndRfcVariant(): void
    {

        $uuid = '861b307b-31b6-4381-8036-c0d1fa3a48c7';
        self::assertTrue(GStringChecker::isUuidV4($uuid));
        self::assertTrue(GStringChecker::isUuidV4(strtoupper($uuid)));
        self::assertFalse(GStringChecker::isUuidV4(str_replace('-4381-', '-1381-', $uuid)));
        self::assertFalse(GStringChecker::isUuidV4(str_replace('-8036-', '-7036-', $uuid)));
        self::assertFalse(GStringChecker::isUuidV4('{' . $uuid . '}'));
        self::assertFalse(GStringChecker::isUuidV4($uuid . "\n"));

    }

    public function testAsciiLettersAreNonemptyAndNeverNormalized(): void
    {

        self::assertTrue(GStringChecker::hasOnlyAsciiLetters('GET'));
        self::assertTrue(GStringChecker::hasOnlyAsciiLetters('aBcZ'));
        foreach (['', 'name1', 'two words', ' withSpace', "name\n", 'имя', 'é'] as $value) {
            self::assertFalse(GStringChecker::hasOnlyAsciiLetters($value));
        }
        self::assertFalse(GStringChecker::hasAsciiControlCharacters(' ordinary text é '));
        self::assertFalse(GStringChecker::hasAsciiControlCharacters(''));
        self::assertTrue(GStringChecker::hasAsciiControlCharacters("before\tbetween\nafter"));

    }

    public function testHttpHeaderSyntaxAndValues(): void
    {

        foreach (['Content-Type', 'X-Request-ID', "!#$%&'*+.^_`|~0123456789-ABCxyz"] as $name) {
            self::assertTrue(GStringChecker::isValidHttpHeaderName($name));
        }
        foreach (['', ':', 'Bad Name', 'Name:', "Name\r\n", 'Заголовок'] as $name) {
            self::assertFalse(GStringChecker::isValidHttpHeaderName($name));
        }

        foreach (['', 'text/plain', " \tvalue\t ", 'значение', "\x80\xff"] as $value) {
            self::assertTrue(GStringChecker::isValidHttpHeaderValue($value));
        }
        foreach (["value\r\nInjected: yes", "value\0", "value\x7f", "value\x0b"] as $value) {
            self::assertFalse(GStringChecker::isValidHttpHeaderValue($value));
        }

        $object = new class {
            public function __toString(): string
            {
                throw new \LogicException('String conversion must not be called.');
            }
        };
        foreach (['hasOnlyAsciiLetters', 'hasAsciiControlCharacters', 'isValidHttpHeaderName', 'isValidHttpHeaderValue'] as $method) {
            self::assertFalse(GStringChecker::$method($object));
        }

    }

    public function testAllByteBoundariesForAsciiAndHeaders(): void
    {

        $headerCharacters = "!#$%&'*+.^_`|~0123456789-ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz";
        for ($byte = 0; $byte <= 255; $byte++) {

            $value = chr($byte);
            self::assertSame(($byte >= 65 && $byte <= 90) || ($byte >= 97 && $byte <= 122),
                GStringChecker::hasOnlyAsciiLetters($value), 'ASCII letter byte ' . $byte);
            self::assertSame($byte < 32 || $byte === 127,
                GStringChecker::hasAsciiControlCharacters('a' . $value . 'z'), 'Control byte ' . $byte);
            self::assertSame(str_contains($headerCharacters, $value),
                GStringChecker::isValidHttpHeaderName($value), 'Header-name byte ' . $byte);
            self::assertSame($byte === 9 || ($byte >= 32 && $byte !== 127),
                GStringChecker::isValidHttpHeaderValue('a' . $value . 'z'), 'Header-value byte ' . $byte);

        }

    }

    public function testMatchesUsesCallerPatternWithoutImplicitAnchoring(): void
    {
        self::assertTrue(GStringChecker::matchesPattern('abc123def', '/[0-9]+/'));
        self::assertFalse(GStringChecker::matchesPattern('abc123def', '/\A[0-9]+\z/D'));
        self::assertFalse(GStringChecker::matchesPattern('abc', '/[0-9]+/'));
    }

    public function testInvalidPatternThrowsWithoutEmittingWarning(): void
    {
        $this->expectException(InvalidArgumentException::class);
        GStringChecker::matchesPattern('abc', '/[/');
    }

}