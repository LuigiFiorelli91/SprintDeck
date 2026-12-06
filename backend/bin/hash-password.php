#!/usr/bin/env php
<?php

declare(strict_types=1);

$password = $argv[1] ?? '';
if ($password === '') {
    $password = bin2hex(random_bytes(16));
    $generated = true;
} else {
    $generated = false;
}

if (mb_strlen($password, 'UTF-8') < 12) {
    fwrite(STDERR, "Password must be at least 12 characters long.\n");
    exit(2);
}

$hash = password_hash($password, PASSWORD_ARGON2ID, [
    'memory_cost' => 65536,
    'time_cost' => 4,
    'threads' => 1,
]);

if ($generated) {
    echo "Generated password (save it now, shown once): {$password}\n";
}
echo "Argon2id hash: {$hash}\n";
exit(0);
