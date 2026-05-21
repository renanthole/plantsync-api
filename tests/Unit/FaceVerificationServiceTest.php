<?php

namespace Tests\Unit;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\FaceEmbeddingExtractorInterface;
use App\DTOs\FaceVerificationResult;
use App\Enums\FaceVerificationStatus;
use App\Exceptions\FaceNotEnrolledException;
use App\Models\User;
use App\Services\FaceVerificationService;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class FaceVerificationServiceTest extends TestCase
{
    private FaceVerificationService $service;

    private UserRepositoryInterface $userRepository;

    private FaceEmbeddingExtractorInterface $embeddingExtractor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->userRepository     = Mockery::mock(UserRepositoryInterface::class);
        $this->embeddingExtractor = Mockery::mock(FaceEmbeddingExtractorInterface::class);
        $this->service            = new FaceVerificationService($this->userRepository, $this->embeddingExtractor);
    }

    public function test_verify_returns_passed_when_embeddings_match(): void
    {
        $embedding = array_fill(0, 128, 1.0);

        $user                 = new User;
        $user->face_embedding = $embedding;

        $this->userRepository
            ->shouldReceive('findById')
            ->once()
            ->andReturn($user);

        $this->embeddingExtractor
            ->shouldReceive('extract')
            ->once()
            ->andReturn($embedding);

        Storage::disk('local')->put('faces/test/img.jpg', 'fake');

        $result = $this->service->verify('some-id', 'faces/test/img.jpg');

        $this->assertInstanceOf(FaceVerificationResult::class, $result);
        $this->assertTrue($result->passed);
        $this->assertEquals(FaceVerificationStatus::Verified, $result->status);
        $this->assertEquals(1.0, $result->confidenceScore);
    }

    public function test_verify_returns_failed_when_embeddings_differ(): void
    {
        $enrolledEmbedding  = array_fill(0, 128, 1.0);
        $capturedEmbedding  = array_fill(0, 128, -1.0);

        $user                 = new User;
        $user->face_embedding = $enrolledEmbedding;

        $this->userRepository
            ->shouldReceive('findById')
            ->once()
            ->andReturn($user);

        $this->embeddingExtractor
            ->shouldReceive('extract')
            ->once()
            ->andReturn($capturedEmbedding);

        Storage::disk('local')->put('faces/test/img.jpg', 'fake');

        $result = $this->service->verify('some-id', 'faces/test/img.jpg');

        $this->assertInstanceOf(FaceVerificationResult::class, $result);
        $this->assertFalse($result->passed);
        $this->assertEquals(FaceVerificationStatus::Failed, $result->status);
        $this->assertLessThan(0.80, $result->confidenceScore);
    }

    public function test_verify_throws_when_face_not_enrolled(): void
    {
        $user                 = new User;
        $user->face_embedding = null;

        $this->userRepository
            ->shouldReceive('findById')
            ->once()
            ->andReturn($user);

        Storage::disk('local')->put('faces/test/img.jpg', 'fake');

        $this->expectException(FaceNotEnrolledException::class);

        $this->service->verify('some-id', 'faces/test/img.jpg');
    }
}

