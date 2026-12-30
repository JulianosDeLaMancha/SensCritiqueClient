<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient;

use Xylis\SensCritiqueClient\Model\User;

final readonly class Session
{
    public function __construct(
        #[\SensitiveParameter] public string $token,
        public \DateTimeImmutable $expiresAt,
        public User $user,
    ) {}
}
