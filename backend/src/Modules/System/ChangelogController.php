<?php

declare(strict_types=1);

namespace SprintDeck\Modules\System;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprintDeck\Common\JsonResponder;
use SprintDeck\Config\VersionProvider;

final readonly class ChangelogController
{
    public function __construct(private VersionProvider $versionProvider)
    {
    }

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return JsonResponder::ok($request, $response, $this->versionProvider->getChangelog());
    }
}
