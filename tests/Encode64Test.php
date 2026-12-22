<?php declare(strict_types=1);

namespace Jawira\PlantUmlTests;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesFunction;
use PHPUnit\Framework\TestCase;
use function Jawira\PlantUml\encode64;

#[CoversFunction('Jawira\PlantUml\encode64')]
#[UsesFunction('Jawira\PlantUml\append3bytes')]
#[UsesFunction('Jawira\PlantUml\encode6bit')]
final class Encode64Test extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function knownValuesProvider(): iterable
    {
        yield 'empty string' => ['', ''];
        yield 'one byte' => ['M', 'JG00'];
        yield 'two bytes' => ['Ma', 'JM40'];
        yield 'three bytes' => ['Man', 'JM5k'];
        yield 'four bytes' => ['Many', 'JM5kUG00'];
        yield 'single null byte' => ["\0", '0000'];
        yield 'three null bytes' => ["\0\0\0", '0000'];
        yield 'three 0xFF bytes' => ["\xFF\xFF\xFF", '____'];
        yield 'six 0xFF bytes' => ["\xFF\xFF\xFF\xFF\xFF\xFF", '________'];
    }

    #[DataProvider('knownValuesProvider')]
    public function testKnownValues(string $input, string $expected): void
    {
        $this->assertSame($expected, encode64($input));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function lengthProvider(): iterable
    {
        foreach ([0 => 0, 1 => 4, 2 => 4, 3 => 4, 4 => 8, 5 => 8, 6 => 8, 7 => 12, 99 => 132, 100 => 136] as $in => $out) {
            yield "$in bytes" => [$in, $out];
        }
    }

    #[DataProvider('lengthProvider')]
    public function testOutputLengthIsPaddedToMultipleOfFour(int $inputLength, int $expectedLength): void
    {
        $this->assertSame($expectedLength, strlen(encode64(str_repeat('x', $inputLength))));
    }

    public function testAllByteValues(): void
    {
        $allBytes = implode('', array_map('chr', range(0, 255)));

        $this->assertSame(Reference::encode64($allBytes), encode64($allBytes));
    }


    public function testMultibyteCharactersAreTreatedAsBytes(): void
    {
        // "é" is 2 bytes in UTF-8, "€" is 3 bytes, "😀" is 4 bytes.
        foreach (['é', '€', '😀', 'ñçà', 'Eğitim'] as $text) {
            $this->assertSame(Reference::encode64($text), encode64($text), "Failed for '$text'");
        }
    }

    public function testMatchesReferenceForEveryLengthUpTo300(): void
    {
        mt_srand(42);
        for ($length = 0; $length <= 300; $length++) {
            $data = '';
            for ($i = 0; $i < $length; $i++) {
                $data .= chr(mt_rand(0, 255));
            }
            $this->assertSame(Reference::encode64($data), encode64($data), "Failed for length $length");
        }
    }

    public function testOutputOnlyContainsPlantUmlAlphabet(): void
    {
        $allBytes = implode('', array_map('chr', range(0, 255)));

        $this->assertMatchesRegularExpression('/^[0-9A-Za-z_-]*$/', encode64($allBytes));
    }

    public function testRoundTripPreservesDataUpToPadding(): void
    {
        foreach (['a', 'ab', 'abc', 'abcd', "\x00\x01\x02\x03\xFE\xFF"] as $data) {
            $decoded = Reference::decode64(encode64($data));
            $this->assertSame($data, substr($decoded, 0, strlen($data)));
            $this->assertSame(str_repeat("\0", strlen($decoded) - strlen($data)), substr($decoded, strlen($data)));
        }
    }
}
