<?php

declare(strict_types=1);

namespace App\Draft;

/**
 * Determines when a draft gets a deletion warning and when it's actually deleted.
 */
class DraftLifespan
{
    private const WARN_AFTER = '+18 months';
    private const DELETE_AFTER = '+2 years';

    public function __construct(
        public readonly \DateTimeImmutable $createdOn,
    ) {
    }

    public function deletedOn(): \DateTimeImmutable
    {
        return $this->createdOn->modify(self::DELETE_AFTER);
    }

    public function shouldWarn(\DateTimeImmutable $now): bool
    {
        return $now >= $this->createdOn->modify(self::WARN_AFTER);
    }

    public function isExpired(\DateTimeImmutable $now): bool
    {
        return $now >= $this->deletedOn();
    }
}
