<?php

declare(strict_types=1);

namespace SprintDeck\Common\Security;

use Ramsey\Uuid\Uuid;
use SprintDeck\Common\Exception\AppException;

/**
 * Universal server-side input sanitizer (BR-011).
 * Protects against XSS, control-character injection, invalid UTF-8, and email header injection.
 */
final class InputSanitizer
{
    public static function sanitizeSingleLine(
        mixed $value,
        string $field,
        int $minLength,
        int $maxLength,
        bool $required = true,
    ): string {
        if ($value === null || $value === '') {
            if ($required) {
                throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                    ['field' => $field, 'reason' => 'This field is required.'],
                ]);
            }

            return '';
        }

        if (!is_string($value)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => 'Must be a string.'],
            ]);
        }

        $clean = self::normalizeUtf8($value, $field);
        // Strip HTML/PHP tags and remove all ASCII control characters including \r, \n, \t, \0
        $clean = strip_tags($clean);
        $clean = (string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', $clean);
        $clean = (string) preg_replace('/\s+/u', ' ', $clean);
        $clean = trim($clean);

        $len = mb_strlen($clean, 'UTF-8');
        if ($required && $len === 0) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => 'This field is required.'],
            ]);
        }
        if ($len > 0 && ($len < $minLength || $len > $maxLength)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => sprintf('Must be between %d and %d characters.', $minLength, $maxLength)],
            ]);
        }

        return $clean;
    }

    public static function sanitizeMultiLine(
        mixed $value,
        string $field,
        int $minLength,
        int $maxLength,
        bool $required = false,
    ): string {
        if ($value === null || $value === '') {
            if ($required) {
                throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                    ['field' => $field, 'reason' => 'This field is required.'],
                ]);
            }

            return '';
        }

        if (!is_string($value)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => 'Must be a string.'],
            ]);
        }

        $clean = self::normalizeUtf8($value, $field);
        $clean = str_replace(["\r\n", "\r"], "\n", $clean);
        $clean = strip_tags($clean);
        // Remove all control chars except newline (\x0A)
        $clean = (string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', $clean);
        $clean = trim($clean);

        $len = mb_strlen($clean, 'UTF-8');
        if ($required && $len === 0) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => 'This field is required.'],
            ]);
        }
        if ($len > 0 && ($len < $minLength || $len > $maxLength)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => sprintf('Must be between %d and %d characters.', $minLength, $maxLength)],
            ]);
        }

        return $clean;
    }

    public static function sanitizeEmail(mixed $value, string $field = 'senderEmail'): string
    {
        if (!is_string($value)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => 'Must be a valid email address.'],
            ]);
        }

        // Strict anti-header-injection check before trimming
        if (preg_match('/[\r\n\x00]/', $value) === 1) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => 'Invalid characters in email address.'],
            ]);
        }

        $clean = strtolower(trim($value));
        if ($clean === '' || mb_strlen($clean, 'UTF-8') > 190 || filter_var($clean, FILTER_VALIDATE_EMAIL) === false) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => 'Must be a valid email address.'],
            ]);
        }

        return $clean;
    }

    public static function requireUuid(mixed $value, string $field, int $statusCode = 400): string
    {
        if (!is_string($value) || !Uuid::isValid(trim($value))) {
            throw new AppException(
                $statusCode,
                $statusCode === 401 ? 'UNAUTHORIZED' : 'BAD_REQUEST',
                sprintf('Invalid or missing UUID for %s.', $field),
            );
        }

        return strtolower(trim($value));
    }

    private static function normalizeUtf8(string $value, string $field): string
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => $field, 'reason' => 'Invalid UTF-8 encoding.'],
            ]);
        }

        return $value;
    }
}
