<?php

namespace App\Providers;

use App\Contracts\Repositories\AlertRepositoryInterface;
use App\Contracts\Repositories\CheckRecordRepositoryInterface;
use App\Contracts\Repositories\FinancialTaskRepositoryInterface;
use App\Contracts\Repositories\HandoverRepositoryInterface;
use App\Contracts\Repositories\NotificationRepositoryInterface;
use App\Contracts\Repositories\SectorRepositoryInterface;
use App\Contracts\Repositories\ShiftReportRepositoryInterface;
use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Contracts\Repositories\ShiftTransferRequestRepositoryInterface;
use App\Contracts\Repositories\TransferSettingRepositoryInterface;
use App\Contracts\Repositories\UnavailabilityRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Contracts\Services\AttendanceServiceInterface;
use App\Contracts\Services\CheckRecordServiceInterface;
use App\Contracts\Services\FaceEmbeddingExtractorInterface;
use App\Contracts\Services\NotificationServiceInterface;
use App\Contracts\Services\ReportPendencyServiceInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\Contracts\Services\ShiftServiceInterface;
use App\Contracts\Services\ShiftTransferRequestServiceInterface;
use App\Contracts\Services\UnavailabilityServiceInterface;
use App\Repositories\AlertRepository;
use App\Repositories\CheckRecordRepository;
use App\Repositories\FinancialTaskRepository;
use App\Repositories\HandoverRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\SectorRepository;
use App\Repositories\ShiftReportRepository;
use App\Repositories\ShiftRepository;
use App\Repositories\ShiftTransferRequestRepository;
use App\Repositories\TransferSettingRepository;
use App\Repositories\UnavailabilityRepository;
use App\Repositories\UserRepository;
use App\Services\AttendanceService;
use App\Services\CheckRecordService;
use App\Services\NotificationService;
use App\Services\ReportPendencyService;
use App\Services\ReportService;
use App\Services\StubFaceEmbeddingExtractor;
use App\Services\ShiftService;
use App\Services\ShiftTransferRequestService;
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
        $this->app->bind(ShiftTransferRequestRepositoryInterface::class, ShiftTransferRequestRepository::class);
        $this->app->bind(TransferSettingRepositoryInterface::class, TransferSettingRepository::class);
        $this->app->bind(SectorRepositoryInterface::class, SectorRepository::class);
        $this->app->bind(ShiftReportRepositoryInterface::class, ShiftReportRepository::class);

        // Services
        $this->app->bind(FaceEmbeddingExtractorInterface::class, StubFaceEmbeddingExtractor::class);
        $this->app->bind(ShiftServiceInterface::class, ShiftService::class);
        $this->app->bind(CheckRecordServiceInterface::class, CheckRecordService::class);
        $this->app->bind(UnavailabilityServiceInterface::class, UnavailabilityService::class);
        $this->app->bind(NotificationServiceInterface::class, NotificationService::class);
        $this->app->bind(ShiftTransferRequestServiceInterface::class, ShiftTransferRequestService::class);
        $this->app->bind(AttendanceServiceInterface::class, AttendanceService::class);
        $this->app->bind(ReportServiceInterface::class, ReportService::class);
        $this->app->bind(ReportPendencyServiceInterface::class, ReportPendencyService::class);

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
            'region'      => config('aws.region'),
            'credentials' => [
                'key'    => config('aws.key'),
                'secret' => config('aws.secret'),
            ],
        ]));
    }
}
