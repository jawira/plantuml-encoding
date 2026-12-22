<?php declare(strict_types=1);

namespace Jawira\PlantUmlTests;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesFunction;
use PHPUnit\Framework\TestCase;
use function Jawira\PlantUml\append3bytes;

#[CoversFunction('Jawira\PlantUml\append3bytes')]
#[UsesFunction('Jawira\PlantUml\encode6bit')]
final class Append3bytesTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, int, string}>
     */
    public static function bytesProvider(): iterable
    {
        yield 'all zeros' => [0x00, 0x00, 0x00, '0000'];
        yield 'all ones' => [0xFF, 0xFF, 0xFF, '____'];
        yield '"Man"' => [77, 97, 110, 'JM5k'];
        yield 'only first byte' => [0xFF, 0x00, 0x00, '_m00'];
        yield 'only second byte' => [0x00, 0xFF, 0x00, '0Fy0'];
        yield 'only third byte' => [0x00, 0x00, 0xFF, '003_'];
        yield 'lowest bit of last byte' => [0x00, 0x00, 0x01, '0001'];
        yield 'highest bit of first byte' => [0x80, 0x00, 0x00, 'W000'];
        yield 'alternating bits' => [0xAA, 0xAA, 0xAA, 'gggg'];
        yield 'inverse alternating bits' => [0x55, 0x55, 0x55, 'LLLL'];
    }

    #[DataProvider('bytesProvider')]
    public function testKnownValues(int $b1, int $b2, int $b3, string $expected): void
    {
        $this->assertSame($expected, append3bytes($b1, $b2, $b3));
    }

    #[DataProvider('bytesProvider')]
    public function testMatchesBase64WithPlantUmlAlphabet(int $b1, int $b2, int $b3, string $expected): void
    {
        $encoded = Reference::encode64(chr($b1) . chr($b2) . chr($b3));

        $this->assertSame($encoded, append3bytes($b1, $b2, $b3));
        $this->assertSame($encoded, $expected);
    }

    public function testAlwaysReturnsFourCharacters(): void
    {
        foreach ([0, 1, 63, 64, 127, 128, 254, 255] as $b) {
            $this->assertSame(4, strlen(append3bytes($b, $b, $b)));
        }
    }

    public function testEverySingleByteValueInEveryPosition(): void
    {
        for ($b = 0; $b < 256; $b++) {
            $this->assertSame(Reference::encode64(chr($b) . "\0\0"), append3bytes($b, 0, 0));
            $this->assertSame(Reference::encode64("\0" . chr($b) . "\0"), append3bytes(0, $b, 0));
            $this->assertSame(Reference::encode64("\0\0" . chr($b)), append3bytes(0, 0, $b));
        }
    }
}
