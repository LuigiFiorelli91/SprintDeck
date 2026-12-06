<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Contact;

use Psr\Log\LoggerInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\Security\InputSanitizer;
use SprintDeck\Common\Security\RateLimiterInterface;
use SprintDeck\Integrations\Mail\MailerInterface;
use SprintDeck\Modules\Audit\AuditRepository;

final readonly class ContactService
{
    private const int MAX_SUBMISSIONS = 5;
    private const int WINDOW_SECONDS = 900;

    public function __construct(
        private ContactRepositoryInterface $contacts,
        private MailerInterface $mailer,
        private RateLimiterInterface $rateLimiter,
        private LoggerInterface $logger,
        private ?AuditRepository $audit = null,
    ) {
    }

    /**
     * @param array<mixed, mixed> $input
     * @return array{id: int, status: string, createdAt: string}
     */
    public function submit(array $input, string $ipAddress): array
    {
        $bucket = 'contact:' . hash('sha256', $ipAddress);
        $this->rateLimiter->hit($bucket, self::MAX_SUBMISSIONS, self::WINDOW_SECONDS);

        // Silent honeypot discard for automated bots
        $honeypot = is_string($input['website'] ?? null) ? trim($input['website']) : '';
        if ($honeypot !== '') {
            return [
                'id' => 0,
                'status' => 'received',
                'createdAt' => gmdate('Y-m-d\TH:i:s\Z'),
            ];
        }

        if (($input['privacyAccepted'] ?? false) !== true) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'privacyAccepted', 'reason' => 'You must accept the privacy notice.'],
            ]);
        }

        $senderName = InputSanitizer::sanitizeSingleLine($input['senderName'] ?? null, 'senderName', 2, 100, true);
        $senderEmail = InputSanitizer::sanitizeEmail($input['senderEmail'] ?? null, 'senderEmail');
        $subject = InputSanitizer::sanitizeSingleLine($input['subject'] ?? null, 'subject', 3, 150, true);
        $messageBody = InputSanitizer::sanitizeMultiLine($input['message'] ?? null, 'message', 10, 4000, true);

        $created = $this->contacts->create($senderName, $senderEmail, $subject, $messageBody);

        try {
            $this->mailer->sendContactNotification($senderName, $senderEmail, $subject, $messageBody, $created['id']);
            $this->contacts->updateEmailDelivery($created['id'], true, null);
        } catch (\Throwable $e) {
            // Message is safely stored in MariaDB; log error and mark email_sent = 0 without failing the user request
            $errorMsg = mb_substr($e->getMessage(), 0, 250);
            $this->contacts->updateEmailDelivery($created['id'], false, $errorMsg);
            $this->logger->warning('Contact email delivery failed', [
                'contactId' => $created['id'],
                'error' => $errorMsg,
            ]);
        }

        $this->audit?->record('contact.submitted', 'public', null, null, $ipAddress, ['contactId' => $created['id']]);

        return [
            'id' => $created['id'],
            'status' => 'received',
            'createdAt' => $created['createdAt'],
        ];
    }
}
