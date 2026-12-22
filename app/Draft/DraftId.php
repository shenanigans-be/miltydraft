<?php

declare(strict_types=1);

namespace App\Draft;

use App\Shared\IdStringBehavior;

class DraftId
{
    use IdStringBehavior;

    public static function generate()
    {
        return date('Ymd') . '_' . bin2hex(random_bytes(8));
    }

    /**
     * Based on the creation date, which is part of the ID.
     * Returns null if there's no creation date to be found.
     */
    public function lifespan(): ?DraftLifespan
    {
        // current format, see generate()
        if (preg_match('/^(\d{4})(\d{2})(\d{2})_[0-9a-f]+$/', $this->value, $matches)) {
            [, $year, $month, $day] = $matches;

            return checkdate((int) $month, (int) $day, (int) $year)
                ? new DraftLifespan(new \DateTimeImmutable("$year-$month-$day"))
                : null;
        }

        // older drafts used uniqid(), which starts with a hexadecimal timestamp
        if (preg_match('/^[0-9a-f]{13}$/', $this->value)) {
            $timestamp = (int) hexdec(substr($this->value, 0, 8));

            return new DraftLifespan(new \DateTimeImmutable(date('Y-m-d', $timestamp)));
        }

        return null;
    }
}
