<?php declare(strict_types=1);

namespace Jawira\PlantUmlTests;

/**
 * Independent reference implementation used to cross-check the library.
 *
 * PlantUML's encoding is standard base64 with a different alphabet, where
 * incomplete 3-byte groups are padded with zero bytes instead of "=".
 */
final class Reference
{
    private const BASE64 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';
    private const PLANTUML = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz-_';

    public static function encode64(string $data): string
    {
        $padded = $data . str_repeat("\0", (3 - strlen($data) % 3) % 3);

        return strtr(base64_encode($padded), self::BASE64, self::PLANTUML);
    }

    public static function decode64(string $encoded): string
    {
        $decoded = base64_decode(strtr($encoded, self::PLANTUML, self::BASE64), true);
        if (false === $decoded) {
            throw new \InvalidArgumentException('Invalid PlantUML encoded string.');
        }

        return $decoded;
    }

    public static function decodep(string $encoded): string
    {
        // Trailing zero bytes added as padding are ignored by gzinflate.
        $inflated = gzinflate(self::decode64($encoded));
        if (false === $inflated) {
            throw new \InvalidArgumentException('Unable to inflate PlantUML encoded string.');
        }

        return $inflated;
    }
}
