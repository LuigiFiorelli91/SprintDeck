<?php

declare(strict_types=1);

namespace SprintDeck\Common;

use DateTimeImmutable;

interface ClockInterface
{
    public function now(): DateTimeImmutable;
}
