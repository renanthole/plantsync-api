<?php

namespace App\Console\Commands;

use Aws\Rekognition\RekognitionClient;
use Illuminate\Console\Command;

class CreateRekognitionCollectionCommand extends Command
{
    protected $signature   = 'rekognition:create-collection';
    protected $description = 'Creates the Rekognition face collection defined in AWS_REKOGNITION_COLLECTION_ID';

    public function handle(RekognitionClient $rekognition): int
    {
        $collectionId = config('aws.rekognition_collection_id');

        if (empty($collectionId)) {
            $this->error('AWS_REKOGNITION_COLLECTION_ID is not set.');
            return self::FAILURE;
        }

        try {
            $result = $rekognition->createCollection([
                'CollectionId' => $collectionId,
            ]);

            $this->info("Collection created successfully.");
            $this->line("ARN: " . $result->get('CollectionArn'));
            $this->line("Status: " . $result->get('StatusCode'));

            return self::SUCCESS;
        } catch (\Aws\Rekognition\Exception\RekognitionException $e) {
            if ($e->getAwsErrorCode() === 'ResourceAlreadyExistsException') {
                $this->warn("Collection '{$collectionId}' already exists.");
                return self::SUCCESS;
            }

            $this->error("AWS error: " . $e->getMessage());
            return self::FAILURE;
        }
    }
}
