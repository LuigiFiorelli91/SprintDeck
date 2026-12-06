<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Contact;

interface ContactRepositoryInterface
{
    /**
     * @return array{id: int, createdAt: string}
     */
    public function create(
        string $senderName,
        string $senderEmail,
        string $subject,
        string $messageBody,
    ): array;

    public function updateEmailDelivery(int $id, bool $sent, ?string $error): void;

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(int $page, int $pageSize, ?string $status = null): array;

    public function updateStatus(int $id, string $status): bool;

    public function delete(int $id): bool;
}
