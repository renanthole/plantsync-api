<?php

namespace Tests\Unit;

use App\Contracts\Repositories\UserRepositoryInterface;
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

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->service        = new FaceVerificationService($this->userRepository);
    }

    public function test_verify_returns_passed_when_user_has_enrolled_embedding(): void
    {
        $embedding = array_fill(0, 128, 1.0);

        $user                 = new User;
        $user->face_embedding = $embedding;

        $this->userRepository
            ->shouldReceive('findById')
            ->once()
            ->andReturn($user);

        Storage::disk('local')->put('faces/test/img.jpg', 'fake');

        $result = $this->service->verify('some-id', 'faces/test/img.jpg');

        $this->assertInstanceOf(FaceVerificationResult::class, $result);
        $this->assertTrue($result->passed);
        $this->assertEquals(FaceVerificationStatus::Verified, $result->status);
        $this->assertGreaterThan(0.0, $result->confidenceScore);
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
