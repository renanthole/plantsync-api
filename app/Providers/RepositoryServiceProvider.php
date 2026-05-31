<?php

namespace App\Providers;

use App\Contracts\Repositories\AlertRepositoryInterface;
use App\Contracts\Repositories\CheckRecordRepositoryInterface;
use App\Contracts\Repositories\FinancialTaskRepositoryInterface;
use App\Contracts\Repositories\HandoverRepositoryInterface;
use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Repositories\UnavailabilityRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\CheckRecordServiceInterface;
use App\Contracts\Services\FaceEmbeddingExtractorInterface;
use App\Contracts\Services\NotificationServiceInterface;
use App\Contracts\Services\ShiftServiceInterface;
use App\Contracts\Services\UnavailabilityServiceInterface;
use App\Repositories\AlertRepository;
use App\Repositories\CheckRecordRepository;
use App\Repositories\FinancialTaskRepository;
use App\Repositories\HandoverRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ShiftRepository;
use App\Repositories\UnavailabilityRepository;
use App\Repositories\UserRepository;
use App\Services\CheckRecordService;
use App\Services\NotificationService;
use App\Services\StubFaceEmbeddingExtractor;
use App\Services\ShiftService;
use App\Services\UnavailabilityService;
use Aws\Rekognition\RekognitionClient;
use Aws\S3\S3Client;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories
        $this->app->bind(AlertRepositoryInterface::class, AlertRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(ShiftRepositoryInterface::class, ShiftRepository::class);
        $this->app->bind(CheckRecordRepositoryInterface::class, CheckRecordRepository::class);
        $this->app->bind(HandoverRepositoryInterface::class, HandoverRepository::class);
        $this->app->bind(UnavailabilityRepositoryInterface::class, UnavailabilityRepository::class);
        $this->app->bind(FinancialTaskRepositoryInterface::class, FinancialTaskRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);

        // Services
        $this->app->bind(FaceEmbeddingExtractorInterface::class, StubFaceEmbeddingExtractor::class);
        $this->app->bind(ShiftServiceInterface::class, ShiftService::class);
        $this->app->bind(CheckRecordServiceInterface::class, CheckRecordService::class);
        $this->app->bind(UnavailabilityServiceInterface::class, UnavailabilityService::class);
        $this->app->bind(NotificationServiceInterface::class, NotificationService::class);

        // AWS clients
        $this->app->singleton(S3Client::class, fn () => new S3Client([
            'version'     => 'latest',
            'region'      => config('aws.region'),
            'credentials' => [
                'key'    => config('aws.key'),
                'secret' => config('aws.secret'),
            ],
        ]));

        $this->app->singleton(RekognitionClient::class, fn () => new RekognitionClient([
            'version'     => 'latest',
            'region'      => config('aws.rekognition_region'),
            'credentials' => [
                'key'    => config('aws.key'),
                'secret' => config('aws.secret'),
            ],
        ]));
    }
}
