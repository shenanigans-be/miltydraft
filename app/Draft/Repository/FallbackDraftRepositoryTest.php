<?php

declare(strict_types=1);

namespace App\Draft\Repository;

use App\Draft\Draft;
use App\Draft\Exceptions\DraftRepositoryException;
use App\Testing\TestCase;
use App\Testing\TestDrafts;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;

class FallbackDraftRepositoryTest extends TestCase
{
    private FakeDraftRepository $primary;
    private FakeDraftRepository $fallback;
    private FallbackDraftRepository $repository;

    #[Before]
    public function setupRepositories(): void
    {
        $this->primary = new FakeDraftRepository();
        $this->fallback = new FakeDraftRepository();
        $this->repository = new FallbackDraftRepository($this->primary, $this->fallback);
    }

    private function draft(string $id): Draft
    {
        $data = [...TestDrafts::provideSingleTestDraft()]['When using a finished draft']['data'];

        return Draft::fromJson([...$data, 'id' => $id]);
    }

    #[Test]
    public function itLoadsFromThePrimaryStorageFirst(): void
    {
        $this->primary->save($this->draft('a'));
        $this->fallback->save($this->draft('a'));

        $this->assertSame($this->primary->load('a'), $this->repository->load('a'));
    }

    #[Test]
    public function itLoadsFromTheFallbackWhenThePrimaryStorageDoesNotHaveTheDraft(): void
    {
        $this->fallback->save($this->draft('a'));

        $this->assertSame($this->fallback->load('a'), $this->repository->load('a'));
    }

    #[Test]
    public function itThrowsWhenNeitherStorageHasTheDraft(): void
    {
        $this->expectException(DraftRepositoryException::class);

        $this->repository->load('a');
    }

    #[Test]
    public function itOnlySavesToThePrimaryStorage(): void
    {
        $this->repository->save($this->draft('a'));

        $this->assertSame(['a'], $this->primary->listIds());
        $this->assertSame([], $this->fallback->listIds());
    }

    #[Test]
    public function itDeletesFromBothStorages(): void
    {
        foreach (['a', 'b', 'c'] as $id) {
            $this->primary->save($this->draft($id));
            $this->fallback->save($this->draft($id));
        }

        $this->repository->delete('a');
        $this->repository->deleteMany(['b']);

        $this->assertSame(['c'], $this->primary->listIds());
        $this->assertSame(['c'], $this->fallback->listIds());
    }

    #[Test]
    public function itListsIdsFromBothStoragesOnce(): void
    {
        $this->primary->save($this->draft('a'));
        $this->primary->save($this->draft('b'));
        $this->fallback->save($this->draft('b'));
        $this->fallback->save($this->draft('c'));

        $this->assertSame(['a', 'b', 'c'], $this->repository->listIds());
    }
}
