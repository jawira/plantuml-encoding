<?php declare(strict_types=1);

namespace Jawira\PlantUmlTests;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function Jawira\PlantUml\encode6bit;

#[CoversFunction('Jawira\PlantUml\encode6bit')]
final class Encode6bitTest extends TestCase
{
    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz-_';

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function allValuesProvider(): iterable
    {
        for ($i = 0; $i < 64; $i++) {
            yield "value $i" => [$i, self::ALPHABET[$i]];
        }
    }

    #[DataProvider('allValuesProvider')]
    public function testEveryValueMapsToPlantUmlAlphabet(int $value, string $expected): void
    {
        $this->assertSame($expected, encode6bit($value));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function boundariesProvider(): iterable
    {
        yield 'first digit' => [0, '0'];
        yield 'last digit' => [9, '9'];
        yield 'first uppercase' => [10, 'A'];
        yield 'last uppercase' => [35, 'Z'];
        yield 'first lowercase' => [36, 'a'];
        yield 'last lowercase' => [61, 'z'];
        yield 'dash' => [62, '-'];
        yield 'underscore' => [63, '_'];
    }

    #[DataProvider('boundariesProvider')]
    public function testRangeBoundaries(int $value, string $expected): void
    {
        $this->assertSame($expected, encode6bit($value));
    }

    public function testAllOutputsAreDistinct(): void
    {
        $outputs = array_map(static fn (int $i): string => encode6bit($i), range(0, 63));

        $this->assertCount(64, array_unique($outputs));
    }

    public function testAllOutputsAreUrlSafe(): void
    {
        for ($i = 0; $i < 64; $i++) {
            $char = encode6bit($i);
            $this->assertSame(1, strlen($char));
            $this->assertSame($char, rawurlencode($char), "Character for $i is not URL-safe");
        }
    }

    /**
     * Current behaviour for values that don't fit in 6 bits.
     *
     * @return iterable<string, array{int}>
     */
    public static function outOfRangeProvider(): iterable
    {
        yield '64' => [64];
        yield '65' => [65];
        yield '100' => [100];
        yield '255' => [255];
        yield 'PHP_INT_MAX' => [PHP_INT_MAX];
    }

    #[DataProvider('outOfRangeProvider')]
    public function testOutOfRangeReturnsQuestionMark(int $value): void
    {
        $this->assertSame('?', encode6bit($value));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function negativeProvider(): iterable
    {
        yield '-1' => [-1];
        yield '-49' => [-49];
        yield 'PHP_INT_MIN' => [PHP_INT_MIN];
    }

    #[DataProvider('negativeProvider')]
    public function testNegativeValueThrowsException(int $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Value must not be negative, $value given.");

        encode6bit($value);
    }
}
