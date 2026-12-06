<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Contact;

use PDO;
use SprintDeck\Common\Database;

final readonly class DatabaseContactRepository implements ContactRepositoryInterface
{
    public function __construct(private Database $database)
    {
    }

    public function create(
        string $senderName,
        string $senderEmail,
        string $subject,
        string $messageBody,
    ): array {
        $pdo = $this->database->pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (sender_name, sender_email, subject, message_body, status, email_sent)
             VALUES (:sender_name, :sender_email, :subject, :message_body, :status, 0)',
        );
        $stmt->execute([
            'sender_name' => $senderName,
            'sender_email' => $senderEmail,
            'subject' => $subject,
            'message_body' => $messageBody,
            'status' => 'unread',
        ]);
        $id = (int) $pdo->lastInsertId();

        $sel = $pdo->prepare('SELECT created_at FROM contact_messages WHERE id = :id');
        $sel->execute(['id' => $id]);
        $createdAt = (string) $sel->fetchColumn();

        return ['id' => $id, 'createdAt' => $createdAt];
    }

    public function updateEmailDelivery(int $id, bool $sent, ?string $error): void
    {
        $stmt = $this->database->pdo()->prepare(
            'UPDATE contact_messages SET email_sent = :sent, email_error = :error WHERE id = :id',
        );
        $stmt->execute([
            'sent' => $sent ? 1 : 0,
            'error' => $error !== null ? mb_substr($error, 0, 255) : null,
            'id' => $id,
        ]);
    }

    public function paginate(int $page, int $pageSize, ?string $status = null): array
    {
        $pdo = $this->database->pdo();
        $where = '';
        $params = [];
        if ($status !== null && in_array($status, ['unread', 'read', 'archived'], true)) {
            $where = 'WHERE status = :status';
            $params['status'] = $status;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $pageSize;
        $stmt = $pdo->prepare(
            "SELECT id, sender_name, sender_email, subject, message_body, status, email_sent, email_error, created_at, updated_at
             FROM contact_messages {$where}
             ORDER BY id DESC
             LIMIT :limit OFFSET :offset",
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($row)) {
                continue;
            }
            $items[] = [
                'id' => (int) $row['id'],
                'senderName' => (string) $row['sender_name'],
                'senderEmail' => (string) $row['sender_email'],
                'subject' => (string) $row['subject'],
                'messageBody' => (string) $row['message_body'],
                'status' => (string) $row['status'],
                'emailSent' => ((int) $row['email_sent']) === 1,
                'emailError' => $row['email_error'] !== null ? (string) $row['email_error'] : null,
                'createdAt' => (string) $row['created_at'],
                'updatedAt' => (string) $row['updated_at'],
            ];
        }

        return ['items' => $items, 'total' => $total];
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->database->pdo()->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->database->pdo()->prepare('DELETE FROM contact_messages WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
