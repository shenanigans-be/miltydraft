<?php

declare(strict_types=1);

namespace App\Draft;

use App\Testing\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class DraftIdTest extends TestCase
{
    public static function provideDatableIds(): iterable
    {
        yield 'current format' => ['20250115_0123456789abcdef', '2025-01-15'];
        yield 'uniqid' => ['693e979ca04c9', '2025-12-14'];
    }

    #[Test]
    #[DataProvider('provideDatableIds')]
    public function itGetsTheLifespanFromTheCreationDate(string $id, string $expected): void
    {
        $this->assertSame($expected . ' 00:00:00', DraftId::fromString($id)->lifespan()->createdOn->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function itUnderstandsNewlyGeneratedIds(): void
    {
        $this->assertNotNull(DraftId::fromString(DraftId::generate())->lifespan());
    }

    public static function provideUndatableIds(): iterable
    {
        yield 'too short' => ['123'];
        yield 'not hexadecimal' => ['some-draft-id'];
        yield 'impossible date' => ['20251399_0123456789abcdef'];
    }

    #[Test]
    #[DataProvider('provideUndatableIds')]
    public function itHasNoLifespanWithoutACreationDate(string $id): void
    {
        $this->assertNull(DraftId::fromString($id)->lifespan());
    }
}
