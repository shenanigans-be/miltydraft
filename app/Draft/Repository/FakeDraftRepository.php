<?php

declare(strict_types=1);

namespace App\Draft\Repository;

use App\Draft\Draft;
use App\Draft\Exceptions\DraftRepositoryException;

/**
 * Keeps drafts in memory
 */
class FakeDraftRepository implements DraftRepository
{
    /** @var array<string, Draft> */
    private array $drafts = [];

    public function load(string $id): Draft
    {
        return $this->drafts[$id] ?? throw DraftRepositoryException::notFound($id);
    }

    public function save(Draft $draft): void
    {
        $this->drafts[$draft->id] = $draft;
    }

    public function delete(string $id): void
    {
        unset($this->drafts[$id]);
    }

    public function deleteMany(array $ids): void
    {
        foreach ($ids as $id) {
            $this->delete($id);
        }
    }

    public function listIds(): array
    {
        return array_map(strval(...), array_keys($this->drafts));
    }
}
