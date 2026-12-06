<?php

declare(strict_types=1);

namespace SprintDeck\Common\Security;

/**
 * Neutralizes CSV Formula Injection (BR-012) for Excel / LibreOffice safety.
 */
final class CsvSanitizer
{
    private const array DANGEROUS_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    public static function sanitizeCell(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, self::DANGEROUS_PREFIXES, true)) {
            return "'" . $value;
        }

        return $value;
    }
}
