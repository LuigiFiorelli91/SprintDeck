<?php

declare(strict_types=1);

namespace SprintDeck\Config;

final readonly class VersionProvider
{
    public function __construct(
        private string $versionFile,
        private string $changelogFile,
    ) {
    }

    public function getVersion(): string
    {
        if (!is_file($this->versionFile) || !is_readable($this->versionFile)) {
            return '0.0.0';
        }

        $content = file_get_contents($this->versionFile);
        if ($content === false) {
            return '0.0.0';
        }

        $trimmed = trim($content);

        return $trimmed !== '' ? $trimmed : '0.0.0';
    }

    /**
     * @return list<array{version: string, date: string, title: string, changes: list<string>}>
     */
    public function getChangelog(): array
    {
        if (!is_file($this->changelogFile) || !is_readable($this->changelogFile)) {
            return [];
        }

        $raw = file_get_contents($this->changelogFile);
        if ($raw === false) {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        if (!is_array($decoded)) {
            return [];
        }

        $entries = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $version = is_string($item['version'] ?? null) ? $item['version'] : '';
            $date = is_string($item['date'] ?? null) ? $item['date'] : '';
            $title = is_string($item['title'] ?? null) ? $item['title'] : '';
            $rawChanges = is_array($item['changes'] ?? null) ? $item['changes'] : [];
            $changes = [];
            foreach ($rawChanges as $change) {
                if (is_string($change)) {
                    $changes[] = $change;
                }
            }
            if ($version !== '' && $title !== '') {
                $entries[] = [
                    'version' => $version,
                    'date' => $date,
                    'title' => $title,
                    'changes' => $changes,
                ];
            }
        }

        return $entries;
    }
}
