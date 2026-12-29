<?php

declare(strict_types=1);

namespace App\Draft\Repository;

use App\Draft\Draft;
use App\Draft\Exceptions\DraftRepositoryException;
use Aws\S3\S3Client;

class S3DraftRepository implements DraftRepository
{
    // limit set by the S3 API
    private const MAX_DELETES_PER_REQUEST = 1000;

    public function __construct(
        private readonly S3Client $client,
        private readonly string $bucket,
    ) {
    }

    /**
     * Reads the connection from env vars, optionally prefixed (e.g. FALLBACK_ for FALLBACK_BUCKET)
     */
    public static function fromEnv(string $prefix = ''): self
    {
        return new self(
            new S3Client([
                'version' => 'latest',
                'region' => env($prefix . 'REGION'),
                'endpoint' => env($prefix . 'ENDPOINT'),
                'use_path_style_endpoint' => filter_var(env($prefix . 'USE_PATH_STYLE_ENDPOINT', false), FILTER_VALIDATE_BOOL),
                'credentials' => [
                    'key' => env($prefix . 'ACCESS_KEY'),
                    'secret' => env($prefix . 'ACCESS_SECRET'),
                ],
            ]),
            env($prefix . 'BUCKET'),
        );
    }

    protected function draftKey(string $id): string
    {
        return 'draft_' . $id . '.json';
    }

    public function load(string $id): Draft
    {
        if (! $this->client->doesObjectExist($this->bucket, $this->draftKey($id))) {
            throw DraftRepositoryException::notFound($id);
        }

        $file = $this->client->getObject([
            'Bucket' => $this->bucket,
            'Key' => $this->draftKey($id),
        ]);

        $rawDraft = (string) $file['Body'];

        return Draft::fromJson(json_decode($rawDraft, true));
    }

    public function save(Draft $draft): void
    {
        $this->client->putObject([
            'Bucket' => $this->bucket,
            'Key' => $this->draftKey($draft->id),
            'Body' => $draft->toFileContent(),
            'ACL' => 'private',
        ]);
    }

    public function delete(string $id): void
    {
        $this->client->deleteObject([
            'Bucket' => $this->bucket,
            'Key' => $this->draftKey($id),
        ]);
    }

    public function deleteMany(array $ids): void
    {
        foreach (array_chunk($ids, self::MAX_DELETES_PER_REQUEST) as $chunk) {
            $result = $this->client->deleteObjects([
                'Bucket' => $this->bucket,
                'Delete' => [
                    'Objects' => array_map(fn (string $id) => ['Key' => $this->draftKey($id)], $chunk),
                    'Quiet' => true,
                ],
            ]);

            // failures of individual files don't make the request itself fail
            if (! empty($result['Errors'])) {
                throw DraftRepositoryException::notDeleted(array_column($result['Errors'], 'Key'));
            }
        }
    }

    public function listIds(): array
    {
        $ids = [];
        // a single request returns 1000 objects at most, the paginator fetches all of them
        $pages = $this->client->getPaginator('ListObjectsV2', [
            'Bucket' => $this->bucket,
            'Prefix' => 'draft_',
        ]);

        foreach ($pages as $page) {
            foreach ($page['Contents'] ?? [] as $object) {
                if (preg_match('/^draft_(.+)\.json$/', $object['Key'], $matches)) {
                    $ids[] = $matches[1];
                }
            }
        }

        return $ids;
    }
}