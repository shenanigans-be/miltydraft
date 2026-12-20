<?php

declare(strict_types=1);

namespace App\Draft\Commands;

use App\Draft\Draft;
use App\Draft\Repository\FakeDraftRepository;
use App\Testing\TestCase;
use App\Testing\TestDrafts;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;

class DeleteExpiredDraftsTest extends TestCase
{
    private const NOW = '2027-01-15 03:00:00';
    private const EXPIRED = '20250115_0123456789abcdef';
    private const EXPIRED_UNIQID = '65f000000a04c'; // march 2024
    private const ALMOST_EXPIRED = '20250116_0123456789abcdef';
    private const RECENT = '20270114_0123456789abcdef';
    private const UNDATABLE = 'who-knows';

    private FakeDraftRepository $repository;

    #[Before]
    public function setupRepository(): void
    {
        $this->repository = new FakeDraftRepository();

        $data = [...TestDrafts::provideSingleTestDraft()]['When using a finished draft']['data'];
        foreach ([self::EXPIRED, self::EXPIRED_UNIQID, self::ALMOST_EXPIRED, self::RECENT, self::UNDATABLE] as $id) {
            $this->repository->save(Draft::fromJson([...$data, 'id' => $id]));
        }
    }

    #[Test]
    public function itOnlyDeletesExpiredDrafts(): void
    {
        $result = (new DeleteExpiredDrafts($this->repository, new \DateTimeImmutable(self::NOW)))->handle();

        $this->assertSame([self::EXPIRED, self::EXPIRED_UNIQID], $result['expired']);
        $this->assertSame([self::UNDATABLE], $result['undatable']);
        $this->assertSame([self::ALMOST_EXPIRED, self::RECENT, self::UNDATABLE], $this->repository->listIds());
    }

    #[Test]
    public function itDeletesNothingOnADryRun(): void
    {
        $result = (new DeleteExpiredDrafts($this->repository, new \DateTimeImmutable(self::NOW), true))->handle();

        $this->assertSame([self::EXPIRED, self::EXPIRED_UNIQID], $result['expired']);
        $this->assertCount(5, $this->repository->listIds());
    }
}
