<?php

namespace App\Helpers;

use Aws\S3\S3Client;
use Throwable;

class S3
{
    private S3Client $s3Client;

    private string $bucketName;

    public function __construct()
    {
        $this->bucketName = $_ENV['S3_BUCKET'] ?? '';

        if ($this->bucketName === '') {
            throw new \RuntimeException('S3_BUCKET is not configured.');
        }

        $this->s3Client = new S3Client([
            'region' => $_ENV['S3_REGION'],
            'credentials' => [
                'key'    => $_ENV['S3_KEY'],
                'secret' => $_ENV['S3_SECRET'],
            ],
        ]);
    }

    /**
     * Upload an object to S3.
     *
     * Required:
     * - Key
     * - Body
     *
     * Optional:
     * - ContentType
     * - ACL
     * - Metadata
     */
    public function put(array $args): bool
    {
        try {
            $args['Bucket'] = $this->bucketName;

            $this->s3Client->putObject($args);

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Check whether an object exists.
     */
    public function doesObjectExist(string $key): bool
    {
        try {
            return $this->s3Client->doesObjectExist(
                $this->bucketName,
                $key
            );
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Retrieve an object from S3.
     *
     * Returns object contents as a string.
     */
    public function get(array $args): string|false
    {
        try {
            $args['Bucket'] = $this->bucketName;

            $result = $this->s3Client->getObject($args);

            return (string) $result['Body'];
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Delete an individual object.
     */
    public function delete(array $args): bool
    {
        try {
            $args['Bucket'] = $this->bucketName;

            $this->s3Client->deleteObject($args);

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Delete all objects under a directory/prefix.
     *
     * Expected:
     * [
     *     'Key' => 'uploads/images/'
     * ]
     */
    public function deleteDir(array $args): bool
    {
        try {
            if (empty($args['Key'])) {
                return false;
            }

            $this->s3Client->deleteMatchingObjects(
                $this->bucketName,
                $args['Key']
            );

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Get the public/object URL.
     */
    public function getUrl(string $key): string|false
    {
        try {
            return $this->s3Client->getObjectUrl(
                $this->bucketName,
                $key
            );
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Generate a temporary download URL.
     *
     * $minutes represents URL validity in minutes.
     */
    public function getPresignedUrl(string $key, int $minutes = 5): string|false
    {
        try {
            if ($minutes < 1) {
                return false;
            }

            $command = $this->s3Client->getCommand('GetObject', [
                'Bucket' => $this->bucketName,
                'Key'    => $key,
            ]);

            $request = $this->s3Client->createPresignedRequest(
                $command,
                "+{$minutes} minutes"
            );

            return (string) $request->getUri();
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * List objects in the bucket.
     *
     * Returns:
     * [
     *     [
     *         'Key'  => 'uploads/image.jpg',
     *         'Size' => '120 KB',
     *         'Date' => '05-12-2026',
     *         'Url'  => 'https://...'
     *     ]
     * ]
     */
    public function list(): array|false
    {
        try {
            $result = $this->s3Client->listObjectsV2([
                'Bucket' => $this->bucketName,
            ]);

            $objects = [];

            foreach ($result['Contents'] ?? [] as $item) {
                $lastModified = $item['LastModified'] ?? null;

                $objects[] = [
                    'Key'  => $item['Key'],
                    'Size' => $this->convertToReadableSize(
                        (int) ($item['Size'] ?? 0)
                    ),
                    'Date' => $lastModified
                        ? $lastModified->format('d-m-Y')
                        : null,
                    'Url'  => $this->getUrl($item['Key']),
                ];
            }

            return $objects;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Convert bytes into a human-readable size.
     */
    public function convertToReadableSize(int $size): string
    {
        if ($size <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $base = (int) floor(log($size, 1024));
        $base = min($base, count($units) - 1);

        $value = $size / (1024 ** $base);

        return round($value, 1) . ' ' . $units[$base];
    }
}
