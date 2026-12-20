<?php

declare(strict_types=1);

namespace App\Draft;

use App\Testing\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class DraftLifespanTest extends TestCase
{
    public static function provideDatableIds(): iterable
    {
        yield 'current format' => ['20250115_0123456789abcdef', '2025-01-15'];
        yield 'uniqid' => ['693e979ca04c9', '2025-12-14'];
    }

    #[Test]
    #[DataProvider('provideDatableIds')]
    public function itGetsTheCreationDateFromTheId(string $id, string $expected): void
    {
        $this->assertSame($expected . ' 00:00:00', DraftLifespan::fromDraftId($id)->createdOn->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function itUnderstandsNewlyGeneratedIds(): void
    {
        $this->assertNotNull(DraftLifespan::fromDraftId(DraftId::generate()));
    }

    public static function provideUndatableIds(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['123'];
        yield 'not hexadecimal' => ['some-draft-id'];
        yield 'impossible date' => ['20251399_0123456789abcdef'];
    }

    #[Test]
    #[DataProvider('provideUndatableIds')]
    public function itReturnsNullWhenThereIsNoDateInTheId(string $id): void
    {
        $this->assertNull(DraftLifespan::fromDraftId($id));
    }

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
        $lifespan = DraftLifespan::fromDraftId('20250115_0123456789abcdef');
        $now = new \DateTimeImmutable($now);

        $this->assertSame('2027-01-15', $lifespan->deletedOn()->format('Y-m-d'));
        $this->assertSame($shouldWarn, $lifespan->shouldWarn($now));
        $this->assertSame($isExpired, $lifespan->isExpired($now));
    }
}
