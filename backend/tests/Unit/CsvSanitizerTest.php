<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SprintDeck\Common\Security\CsvSanitizer;

final class CsvSanitizerTest extends TestCase
{
    public function testPrefixesDangerousFormulaCharacters(): void
    {
        self::assertSame("'=CMD|' /C calc'!A0", CsvSanitizer::sanitizeCell("=CMD|' /C calc'!A0"));
        self::assertSame("'+1+2", CsvSanitizer::sanitizeCell('+1+2'));
        self::assertSame("'-1+2", CsvSanitizer::sanitizeCell('-1+2'));
        self::assertSame("'@SUM(A1:A2)", CsvSanitizer::sanitizeCell('@SUM(A1:A2)'));
        self::assertSame("'\tmalicious", CsvSanitizer::sanitizeCell("\tmalicious"));
    }

    public function testLeavesSafeTextUnchanged(): void
    {
        self::assertSame('US-101 Login OAuth', CsvSanitizer::sanitizeCell('US-101 Login OAuth'));
        self::assertSame('', CsvSanitizer::sanitizeCell(''));
    }
}
