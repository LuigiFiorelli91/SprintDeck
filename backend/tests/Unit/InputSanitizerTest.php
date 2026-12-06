<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\Security\InputSanitizer;

final class InputSanitizerTest extends TestCase
{
    public function testSanitizeSingleLineStripsHtmlTagsAndControlChars(): void
    {
        $clean = InputSanitizer::sanitizeSingleLine("  <b>Sprint</b>\r\n<script>alert(1)</script> 24\x00  ", 'title', 1, 120);
        self::assertSame('Sprint alert(1) 24', $clean);
    }

    public function testSanitizeMultiLinePreservesNewlinesAndStripsHtml(): void
    {
        $clean = InputSanitizer::sanitizeMultiLine("Line 1\r\n<b>Line 2</b>\x07", 'message', 1, 500, true);
        self::assertSame("Line 1\nLine 2", $clean);
    }

    public function testSanitizeEmailRejectsHeaderInjection(): void
    {
        $this->expectException(AppException::class);
        InputSanitizer::sanitizeEmail("victim@example.com\r\nBcc: evil@example.com");
    }

    public function testSanitizeEmailNormalizesValidAddress(): void
    {
        self::assertSame('mario.rossi@example.com', InputSanitizer::sanitizeEmail('  Mario.Rossi@Example.COM  '));
    }

    public function testRequireUuidRejectsInvalidToken(): void
    {
        $this->expectException(AppException::class);
        InputSanitizer::requireUuid("' OR 1=1 --", 'sessionToken');
    }

    public function testRequireUuidAcceptsValidUuid(): void
    {
        $uuid = '550E8400-E29B-41D4-A716-446655440000';
        self::assertSame('550e8400-e29b-41d4-a716-446655440000', InputSanitizer::requireUuid($uuid, 'sessionToken'));
    }
}
