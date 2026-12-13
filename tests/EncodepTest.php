<?php declare(strict_types=1);

namespace Jawira\PlantUmlTests;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesFunction;
use PHPUnit\Framework\TestCase;
use function Jawira\PlantUml\encodep;

#[CoversFunction('Jawira\PlantUml\encodep')]
#[UsesFunction('Jawira\PlantUml\encode64')]
#[UsesFunction('Jawira\PlantUml\append3bytes')]
#[UsesFunction('Jawira\PlantUml\encode6bit')]
final class EncodepTest extends TestCase
{
    /**
     * Expected values were produced by PlantUML itself.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function knownDiagramsProvider(): iterable
    {
        yield 'without start/end tags' => [
            'Bob -> Alice : hello',
            'SyfFKj2rKt3CoKnELR1Io4ZDoSa70000',
        ];
        yield 'sequence diagram' => [
            "@startuml\nBob -> Alice : hello\n@enduml",
            'SoWkIImgAStDuNBAJrBGjLDmpCbCJbMmKiX8pSd9vt98pKi1IW80',
        ];
        yield 'accented characters' => [
            '(ûüù)->(ñçà)',
            'qpYy-_2UmpirTUqq3cyylFpm0aq0',
        ];
        yield 'turkish characters' => [
            "@startuml\nEğitim - Eğitim : Eğitim >\n@enduml",
            'SoWkIImgAStDuN8zCZ-p93DNGLS1nhA2i-ou75BpKe2g0000',
        ];
        yield 'multiline activity' => [
            "@startuml\n:Hello world;\n:This is defined on\nseveral **lines**;\n@enduml",
            'SoWkIImgAStDuRBoICt9oLSepo_AIR7ciWh9o2nM0AAKrBJClDGKXVmyhkBKijIYn1m5BQqSe52nbfOrbqDgNWfGCm00',
        ];
        yield 'empty string' => [
            '',
            '0m00',
        ];
        yield 'empty diagram' => [
            "@startuml\n@enduml",
            'SoWkIImgAStDuN98pKi1qW00',
        ];
        yield 'with theme' => [
            "@startuml\n!theme mars\nBob -> Alice : hello\n@enduml",
            'SoWkIImgAStDuL8ioKZDJLN8JImgvdBAJrBGjLDmpCbCJbMmKiX8pSd9vt98pKi1AWG0',
        ];
    }

    #[DataProvider('knownDiagramsProvider')]
    public function testKnownDiagrams(string $diagram, string $expected): void
    {
        $this->assertSame($expected, encodep($diagram));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function diagramsProvider(): iterable
    {
        foreach (self::knownDiagramsProvider() as $name => [$diagram]) {
            yield $name => [$diagram];
        }
        yield 'single character' => ['a'];
        yield 'windows line endings' => ["@startuml\r\nBob -> Alice : hello\r\n@enduml"];
        yield 'tabs and spaces' => ["@startuml\n\tBob ->    Alice\n@enduml"];
        yield 'emoji' => ["@startuml\nBob -> Alice : 😀🎉\n@enduml"];
        yield 'chinese' => ["@startuml\n鲍勃 -> 爱丽丝 : 你好\n@enduml"];
        yield 'arabic' => ["@startuml\nBob -> Alice : مرحبا\n@enduml"];
        yield 'cyrillic' => ["@startuml\nБоб -> Алиса : привет\n@enduml"];
        yield 'url special characters' => ["@startuml\nA -> B : ?&=#%+/ \"quotes\" 'single'\n@enduml"];
        yield 'null byte' => ["a\0b"];
        yield 'class diagram' => ["@startuml\nclass Car {\n  +String model\n  +drive(): void\n}\nCar <|-- Truck\n@enduml"];
        yield 'long repetitive diagram' => ["@startuml\n" . str_repeat("Bob -> Alice : hello\n", 1000) . '@enduml'];
        yield 'long random-ish diagram' => ["@startuml\n" . implode("\n", array_map(static fn (int $i): string => "A$i -> B" . ($i * 7919 % 1000) . " : msg$i", range(1, 500))) . "\n@enduml"];
    }

    #[DataProvider('diagramsProvider')]
    public function testCanBeDecodedBackToOriginal(string $diagram): void
    {
        $this->assertSame($diagram, Reference::decodep(encodep($diagram)));
    }

    #[DataProvider('diagramsProvider')]
    public function testOutputIsUrlSafe(string $diagram): void
    {
        $encoded = encodep($diagram);

        $this->assertMatchesRegularExpression('/^[0-9A-Za-z_-]+$/', $encoded);
        $this->assertSame($encoded, rawurlencode($encoded));
    }

    #[DataProvider('diagramsProvider')]
    public function testOutputLengthIsMultipleOfFour(string $diagram): void
    {
        $this->assertSame(0, strlen(encodep($diagram)) % 4);
    }

    #[DataProvider('diagramsProvider')]
    public function testIsDeterministic(string $diagram): void
    {
        $this->assertSame(encodep($diagram), encodep($diagram));
    }

    public function testDifferentDiagramsGiveDifferentOutput(): void
    {
        $this->assertNotSame(
            encodep("@startuml\nBob -> Alice : hello\n@enduml"),
            encodep("@startuml\nBob -> Alice : Hello\n@enduml"),
        );
    }

    public function testRepetitiveDiagramIsCompressed(): void
    {
        $diagram = "@startuml\n" . str_repeat("Bob -> Alice : hello\n", 1000) . '@enduml';

        $this->assertLessThan(strlen($diagram) / 10, strlen(encodep($diagram)));
    }

    public function testUsesRawDeflateAtMaximumCompression(): void
    {
        $diagram = "@startuml\nBob -> Alice : hello\n@enduml";

        $this->assertSame(Reference::encode64((string) gzdeflate($diagram, 9)), encodep($diagram));
    }
}
