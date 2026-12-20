<?php

declare(strict_types=1);

namespace App\Draft\Commands;

use App\Draft\DraftLifespan;
use App\Draft\Repository\DraftRepository;
use App\Shared\Command;

class DeleteExpiredDrafts implements Command
{
    public function __construct(
        private readonly DraftRepository $repository,
        private readonly \DateTimeImmutable $now,
        private readonly bool $dryRun = false,
    ) {
    }

    /**
     * @return array{expired: array<string>, undatable: array<string>}
     */
    public function handle(): array
    {
        $result = ['expired' => [], 'undatable' => []];

        foreach ($this->repository->listIds() as $id) {
            $lifespan = DraftLifespan::fromDraftId($id);

            if ($lifespan == null) {
                // never delete something if we don't know how old it is
                $result['undatable'][] = $id;
            } elseif ($lifespan->isExpired($this->now)) {
                $result['expired'][] = $id;
            }
        }

        if (! $this->dryRun && $result['expired'] !== []) {
            $this->repository->deleteMany($result['expired']);
        }

        return $result;
    }
}
