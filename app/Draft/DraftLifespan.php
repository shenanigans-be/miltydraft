<?php

declare(strict_types=1);

namespace App\Draft;

/**
 * Determines when a draft gets a deletion warning and when it's actually deleted.
 *
 * Based on the creation date, which is part of every draft ID.
 */
class DraftLifespan
{
    private const WARN_AFTER = '+18 months';
    private const DELETE_AFTER = '+2 years';

    private function __construct(
        public readonly \DateTimeImmutable $createdOn,
    ) {
    }

    /**
     * Returns null if there's no creation date to be found in the ID
     */
    public static function fromDraftId(string $id): ?self
    {
        // current format, see DraftId::generate()
        if (preg_match('/^(\d{4})(\d{2})(\d{2})_[0-9a-f]+$/', $id, $matches)) {
            [, $year, $month, $day] = $matches;

            return checkdate((int) $month, (int) $day, (int) $year)
                ? new self(new \DateTimeImmutable("$year-$month-$day"))
                : null;
        }

        // older drafts used uniqid(), which starts with a hexadecimal timestamp
        if (preg_match('/^[0-9a-f]{13}$/', $id)) {
            $timestamp = (int) hexdec(substr($id, 0, 8));

            return new self(new \DateTimeImmutable(date('Y-m-d', $timestamp)));
        }

        return null;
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
