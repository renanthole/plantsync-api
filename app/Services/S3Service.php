<?php

namespace App\Services;

use Aws\S3\S3Client;
use Illuminate\Http\UploadedFile;

class S3Service
{
    public function __construct(
        private readonly S3Client $s3,
    ) {}

    public function upload(UploadedFile $photo, string $path): string
    {
        $bucket = config('aws.s3_bucket');
        $region = config('aws.region');

        $this->s3->putObject([
            'Bucket'      => $bucket,
            'Key'         => $path,
            'Body'        => fopen($photo->getRealPath(), 'rb'),
            'ContentType' => $photo->getMimeType() ?? 'image/jpeg',
        ]);

        return "https://{$bucket}.s3.{$region}.amazonaws.com/{$path}";
    }

    public function delete(string $path): void
    {
        $this->s3->deleteObject([
            'Bucket' => config('aws.s3_bucket'),
            'Key'    => $path,
        ]);
    }
}
