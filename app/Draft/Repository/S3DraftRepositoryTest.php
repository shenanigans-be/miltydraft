<?php

declare(strict_types=1);

namespace App\Draft\Repository;

use App\Draft\Exceptions\DraftRepositoryException;
use App\Testing\TestCase;
use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Aws\S3\S3Client;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;

/**
 * Uses mocked responses, so no actual requests are made and no credentials are needed
 *
 * @todo test loading and saving
 */
class S3DraftRepositoryTest extends TestCase
{
    /** @var array<CommandInterface> */
    private array $commands = [];

    #[Before]
    public function setupBucket(): void
    {
        $_ENV['BUCKET'] = 'test-bucket';
    }

    #[After]
    public function unsetBucket(): void
    {
        unset($_ENV['BUCKET']);
    }

    private function repositoryWithResponses(array ...$responses): S3DraftRepository
    {
        $handler = new MockHandler();
        foreach ($responses as $response) {
            $handler->append(function (CommandInterface $command) use ($response) {
                $this->commands[] = $command;

                return new Result($response);
            });
        }

        return new S3DraftRepository(new S3Client([
            'version' => 'latest',
            'region' => 'us-east-1',
            'credentials' => ['key' => 'fake', 'secret' => 'fake'],
            'handler' => $handler,
        ]));
    }

    #[Test]
    public function itDeletesMultipleDraftsInOneRequest(): void
    {
        $this->repositoryWithResponses([])->deleteMany(['a', 'b']);

        $this->assertCount(1, $this->commands);
        $this->assertSame('DeleteObjects', $this->commands[0]->getName());
        $this->assertSame('test-bucket', $this->commands[0]['Bucket']);
        $this->assertSame(
            [['Key' => 'draft_a.json'], ['Key' => 'draft_b.json']],
            $this->commands[0]['Delete']['Objects'],
        );
    }

    #[Test]
    public function itSplitsDeletesThatExceedTheRequestLimit(): void
    {
        $ids = array_map(strval(...), range(1, 1500));

        $this->repositoryWithResponses([], [])->deleteMany($ids);

        $this->assertSame(
            [1000, 500],
            array_map(fn (CommandInterface $command) => count($command['Delete']['Objects']), $this->commands),
        );
    }

    #[Test]
    public function itThrowsWhenADraftCouldNotBeDeleted(): void
    {
        $repository = $this->repositoryWithResponses(['Errors' => [['Key' => 'draft_b.json']]]);

        $this->expectException(DraftRepositoryException::class);
        $this->expectExceptionMessage('draft_b.json');

        $repository->deleteMany(['a', 'b']);
    }

    #[Test]
    public function itListsDraftIdsFromAllPages(): void
    {
        $repository = $this->repositoryWithResponses(
            ['IsTruncated' => true, 'NextContinuationToken' => 'next', 'Contents' => [['Key' => 'draft_a.json'], ['Key' => 'draft_other.txt']]],
            ['IsTruncated' => false, 'Contents' => [['Key' => 'draft_b.json']]],
        );

        $this->assertSame(['a', 'b'], $repository->listIds());
        $this->assertSame('next', $this->commands[1]['ContinuationToken']);
    }
}
