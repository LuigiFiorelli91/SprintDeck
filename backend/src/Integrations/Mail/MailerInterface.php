<?php

declare(strict_types=1);

namespace SprintDeck\Integrations\Mail;

interface MailerInterface
{
    /**
     * Sends a plain-text notification email for a contact submission.
     *
     * @throws \RuntimeException on transport failure
     */
    public function sendContactNotification(
        string $senderName,
        string $senderEmail,
        string $subject,
        string $messageBody,
        int $messageId,
    ): void;
}
