<?php

namespace Tests\Feature;

use App\DTOs\FaceMatchResult;
use App\Enums\PunchType;
use App\Models\TimePunchRecord;
use App\Models\User;
use App\Services\FaceRecognitionService;
use Aws\Rekognition\Exception\RekognitionException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaceRecognitionTest extends TestCase
{
    use RefreshDatabase;

    // ─── helpers ──────────────────────────────────────────────────────────────

    private function adminHeaders(): array
    {
        $admin = User::factory()->admin()->create();

        return ['Authorization' => 'Bearer ' . $admin->createToken('test')->plainTextToken];
    }

    private function fakePhoto(): UploadedFile
    {
        return UploadedFile::fake()->image('face.jpg');
    }

    // ─── enrollFace ───────────────────────────────────────────────────────────

    public function test_admin_can_enroll_face_successfully(): void
    {
        $employee = User::factory()->create();
        $headers  = $this->adminHeaders();

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('registerFace')
            ->once()
            ->andReturnNull();

        $this->withHeaders($headers)
            ->postJson("/api/v1/employees/{$employee->id}/face", [
                'photo' => $this->fakePhoto(),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Face enrolled successfully')
            ->assertJsonPath('data.id', $employee->id);
    }

    public function test_enroll_face_returns_404_when_employee_not_found(): void
    {
        $headers = $this->adminHeaders();

        $this->withHeaders($headers)
            ->postJson('/api/v1/employees/non-existent-id/face', [
                'photo' => $this->fakePhoto(),
            ])
            ->assertNotFound();
    }

    public function test_enroll_face_requires_photo_field(): void
    {
        $employee = User::factory()->create();
        $headers  = $this->adminHeaders();

        $this->withHeaders($headers)
            ->postJson("/api/v1/employees/{$employee->id}/face", [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.photo.0', 'The photo field is required.');
    }

    public function test_enroll_face_returns_422_when_no_face_detected(): void
    {
        $employee = User::factory()->create();
        $headers  = $this->adminHeaders();

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('registerFace')
            ->once()
            ->andThrow(new \App\Exceptions\NoFaceDetectedException());

        $this->withHeaders($headers)
            ->postJson("/api/v1/employees/{$employee->id}/face", [
                'photo' => $this->fakePhoto(),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No face detected in the provided image.');
    }

    public function test_enroll_face_returns_422_when_multiple_faces_detected(): void
    {
        $employee = User::factory()->create();
        $headers  = $this->adminHeaders();

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('registerFace')
            ->once()
            ->andThrow(new \App\Exceptions\MultipleFacesException());

        $this->withHeaders($headers)
            ->postJson("/api/v1/employees/{$employee->id}/face", [
                'photo' => $this->fakePhoto(),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Multiple faces detected in the provided image.');
    }

    // ─── timeclock/punch ──────────────────────────────────────────────────────

    public function test_punch_records_time_entry_when_face_recognized(): void
    {
        $employee = User::factory()->create();

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('recognize')
            ->once()
            ->andReturn(new FaceMatchResult(
                employee: $employee,
                frameUrl: 'https://bucket.s3.us-east-1.amazonaws.com/frames/tmp_uuid.jpg',
            ));

        $this->withHeaders($this->adminHeaders())->postJson('/api/v1/timeclock/punch', [
            'photo' => $this->fakePhoto(),
            'type'  => PunchType::In->value,
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Time punch recorded successfully')
            ->assertJsonPath('data.type', PunchType::In->value)
            ->assertJsonPath('data.employee.id', $employee->id);

        $this->assertDatabaseHas('time_punch_records', [
            'user_id' => $employee->id,
            'type'    => PunchType::In->value,
        ]);
    }

    public function test_punch_returns_422_when_face_not_recognized(): void
    {
        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('recognize')
            ->once()
            ->andReturn(null);

        $this->withHeaders($this->adminHeaders())->postJson('/api/v1/timeclock/punch', [
            'photo' => $this->fakePhoto(),
            'type'  => PunchType::In->value,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Face not recognized or similarity below threshold');

        $this->assertDatabaseCount('time_punch_records', 0);
    }

    public function test_punch_returns_422_when_similarity_below_threshold(): void
    {
        // Rekognition retorna lista vazia → recognize() retorna null
        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('recognize')
            ->once()
            ->andReturn(null);

        $this->withHeaders($this->adminHeaders())->postJson('/api/v1/timeclock/punch', [
            'photo' => $this->fakePhoto(),
            'type'  => PunchType::Out->value,
        ])
            ->assertUnprocessable();
    }

    public function test_punch_returns_error_when_employee_not_found_in_database(): void
    {
        // Rekognition encontrou face mas employee foi removido do banco
        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('recognize')
            ->once()
            ->andReturn(null);

        $this->withHeaders($this->adminHeaders())->postJson('/api/v1/timeclock/punch', [
            'photo' => $this->fakePhoto(),
            'type'  => PunchType::In->value,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Face not recognized or similarity below threshold');
    }

    public function test_punch_requires_photo_and_type(): void
    {
        $this->withHeaders($this->adminHeaders())->postJson('/api/v1/timeclock/punch', [])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['photo', 'type']]);
    }

    public function test_punch_requires_valid_type_enum(): void
    {
        $this->withHeaders($this->adminHeaders())->postJson('/api/v1/timeclock/punch', [
            'photo' => $this->fakePhoto(),
            'type'  => 'invalid_type',
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['type']]);
    }

    // ─── AWS failure ──────────────────────────────────────────────────────────

    public function test_enroll_face_propagates_aws_exception_as_500(): void
    {
        $employee = User::factory()->create();
        $headers  = $this->adminHeaders();

        $awsException = $this->createMock(RekognitionException::class);

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('registerFace')
            ->once()
            ->andThrow($awsException);

        $this->withHeaders($headers)
            ->postJson("/api/v1/employees/{$employee->id}/face", [
                'photo' => $this->fakePhoto(),
            ])
            ->assertServerError();
    }

    public function test_punch_propagates_aws_exception_as_500(): void
    {
        $awsException = $this->createMock(RekognitionException::class);

        $this->mock(FaceRecognitionService::class)
            ->shouldReceive('recognize')
            ->once()
            ->andThrow($awsException);

        $this->withHeaders($this->adminHeaders())->postJson('/api/v1/timeclock/punch', [
            'photo' => $this->fakePhoto(),
            'type'  => PunchType::In->value,
        ])
            ->assertServerError();
    }
}
