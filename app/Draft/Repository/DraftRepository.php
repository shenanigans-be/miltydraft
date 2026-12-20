<?php

declare(strict_types=1);

namespace App\Draft\Repository;

use App\Draft\Draft;

interface DraftRepository
{
    public function load(string $id): Draft;
    public function save(Draft $draft);
    public function delete(string $id);

    /**
     * @param array<string> $ids
     */
    public function deleteMany(array $ids): void;

    /**
     * @return array<string>
     */
    public function listIds(): array;
}