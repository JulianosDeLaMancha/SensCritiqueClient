<?php

declare(strict_types=1);

namespace SensCritique;

use SensCritique\Model\User;

final readonly class Session
{
    public function __construct(
        #[\SensitiveParameter] public string $token,
        public \DateTimeImmutable $expiresAt,
        public User $user,
    ) {}
}
