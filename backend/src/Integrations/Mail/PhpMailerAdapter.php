<?php

declare(strict_types=1);

namespace SprintDeck\Integrations\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use SprintDeck\Config\AppConfig;

/**
 * PHPMailer adapter supporting configurable SMTP, local VPS mail(), or null (dev/test).
 */
final readonly class PhpMailerAdapter implements MailerInterface
{
    public function __construct(private AppConfig $config)
    {
    }

    public function sendContactNotification(
        string $senderName,
        string $senderEmail,
        string $subject,
        string $messageBody,
        int $messageId,
    ): void {
        if ($this->config->mailDriver === 'null') {
            return;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->Timeout = 10;

            if ($this->config->mailDriver === 'smtp') {
                $mail->isSMTP();
                $mail->Host = $this->config->smtpHost;
                $mail->Port = $this->config->smtpPort;
                if ($this->config->smtpEncryption === 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                } elseif ($this->config->smtpEncryption === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } else {
                    $mail->SMTPSecure = '';
                    $mail->SMTPAutoTLS = false;
                }
                if ($this->config->smtpUsername !== '') {
                    $mail->SMTPAuth = true;
                    $mail->Username = $this->config->smtpUsername;
                    $mail->Password = $this->config->smtpPassword;
                }
            } else {
                $mail->isMail();
            }

            $mail->setFrom($this->config->mailFromAddress, $this->config->mailFromName);
            $mail->addAddress($this->config->mailContactRecipient);
            $mail->addReplyTo($senderEmail, $senderName);

            $mail->isHTML(false);
            $mail->Subject = '[SprintDeck Contact #' . $messageId . '] ' . $subject;
            $mail->Body = implode("\n", [
                'New contact message received on SprintDeck — Planning Poker',
                '-----------------------------------------------------------',
                'Message ID: #' . $messageId,
                'From: ' . $senderName . ' <' . $senderEmail . '>',
                'Subject: ' . $subject,
                'Admin Dashboard: ' . $this->config->baseUrl . '/admin',
                '',
                'Message:',
                $messageBody,
            ]);

            $mail->send();
        } catch (\Throwable $e) {
            throw new RuntimeException('Email delivery failed: ' . mb_substr($e->getMessage(), 0, 200), 0, $e);
        }
    }
}
