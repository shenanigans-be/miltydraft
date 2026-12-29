<?php

declare(strict_types=1);

namespace App\Draft\Repository;

use App\Draft\Draft;
use App\Draft\Exceptions\DraftRepositoryException;

/**
 * Temporary, while drafts move to a new storage: reads from the new storage first, then the old one.
 * Writes only go to the new storage; deletes go to both, so expired drafts don't come back with the copy.
 */
class FallbackDraftRepository implements DraftRepository
{
    public function __construct(
        private readonly DraftRepository $primary,
        private readonly DraftRepository $fallback,
    ) {
    }

    public function load(string $id): Draft
    {
        try {
            return $this->primary->load($id);
        } catch (DraftRepositoryException) {
            return $this->fallback->load($id);
        }
    }

    public function save(Draft $draft): void
    {
        $this->primary->save($draft);
    }

    public function delete(string $id): void
    {
        $this->primary->delete($id);
        $this->fallback->delete($id);
    }

    public function deleteMany(array $ids): void
    {
        $this->primary->deleteMany($ids);
        $this->fallback->deleteMany($ids);
    }

    public function listIds(): array
    {
        return array_values(array_unique([...$this->primary->listIds(), ...$this->fallback->listIds()]));
    }
}
