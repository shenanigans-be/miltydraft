<?php

declare(strict_types=1);

namespace App\Draft\Repository;

use App\Draft\Draft;
use App\Testing\TestCase;
use App\Testing\TestDrafts;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Test;

class LocalDraftRepositoryTest extends TestCase
{
    protected $draftsToCleanUp = [];

    #[Test]
    #[DataProviderExternal(TestDrafts::class, 'provideSingleTestDraft')]
    public function itCanSaveADraft($data): void
    {
        $d = Draft::fromJson($data);
        $repository = new LocalDraftRepository();

        $repository->save($d);

        $this->draftsToCleanUp[] = $d->id;

        $draftPath = 'tmp/test-drafts/draft_' . $d->id . '.json';

        $this->assertFileExists($draftPath);
        $content = json_decode(file_get_contents($draftPath));

        $this->assertSame($content->id, $d->id);
        $this->assertSame($content->draft->current, $d->currentPlayerId->value);
    }

    #[Test]
    #[DataProviderExternal(TestDrafts::class, 'provideSingleTestDraft')]
    public function itCanLoadADraft($data): void
    {
        $draftPath = 'tmp/test-drafts/draft_' . $data['id'] . '.json';
        file_put_contents($draftPath, json_encode($data));
        $this->draftsToCleanUp[] = $data['id'];
        $repository = new LocalDraftRepository();

        $draft = $repository->load($data['id']);

        $this->assertSame($draft->id, $data['id']);
        $this->assertSame($draft->currentPlayerId->value, $data['draft']['current']);
    }

    #[Test]
    #[DataProviderExternal(TestDrafts::class, 'provideSingleTestDraft')]
    public function itCanListDraftIds($data): void
    {
        $repository = new LocalDraftRepository();
        $ids = ['20250115_00000000000000aa', '65f000000a0aa'];

        foreach ($ids as $id) {
            $repository->save(Draft::fromJson([...$data, 'id' => $id]));
            $this->draftsToCleanUp[] = $id;
        }

        // other tests might be saving drafts at the same time
        $this->assertSame($ids, array_values(array_intersect($repository->listIds(), $ids)));
    }

    #[Test]
    #[DataProviderExternal(TestDrafts::class, 'provideSingleTestDraft')]
    public function itCanDeleteMultipleDrafts($data): void
    {
        $repository = new LocalDraftRepository();
        $ids = ['20250115_00000000000000ba', '20250115_00000000000000bb', '20250115_00000000000000bc'];
        foreach ($ids as $id) {
            $repository->save(Draft::fromJson([...$data, 'id' => $id]));
        }
        $this->draftsToCleanUp[] = $ids[2];

        $repository->deleteMany([$ids[0], $ids[1]]);

        $this->assertSame([$ids[2]], array_values(array_intersect($repository->listIds(), $ids)));
    }

    #[After]
    protected function cleanupAfterTests(): void
    {
        $r = new LocalDraftRepository();
        foreach ($this->draftsToCleanUp as $id) {
            $r->delete($id);
        }
    }
}