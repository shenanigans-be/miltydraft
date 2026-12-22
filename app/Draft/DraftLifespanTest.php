<?php

declare(strict_types=1);

namespace App\Draft;

use App\Testing\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class DraftLifespanTest extends TestCase
{
    public static function provideMoments(): iterable
    {
        yield 'just created' => ['2025-01-15 12:00:00', false, false];
        yield 'right before 18 months' => ['2026-07-14 23:59:59', false, false];
        yield 'exactly 18 months' => ['2026-07-15 00:00:00', true, false];
        yield 'right before 2 years' => ['2027-01-14 23:59:59', true, false];
        yield 'exactly 2 years' => ['2027-01-15 00:00:00', true, true];
        yield 'much later' => ['2030-01-01 00:00:00', true, true];
    }

    #[Test]
    #[DataProvider('provideMoments')]
    public function itWarnsAfter18MonthsAndExpiresAfter2Years(string $now, bool $shouldWarn, bool $isExpired): void
    {
        $lifespan = new DraftLifespan(new \DateTimeImmutable('2025-01-15'));
        $now = new \DateTimeImmutable($now);

        $this->assertSame('2027-01-15', $lifespan->deletedOn()->format('Y-m-d'));
        $this->assertSame($shouldWarn, $lifespan->shouldWarn($now));
        $this->assertSame($isExpired, $lifespan->isExpired($now));
    }
}
