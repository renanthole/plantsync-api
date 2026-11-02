<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CheckRecordController;
use App\Http\Controllers\Api\FaceRecognitionController;
use App\Http\Controllers\Api\FinancialTaskController;
use App\Http\Controllers\Api\HandoverController;
use App\Http\Controllers\Api\HoursDemandController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\Panel\AttendanceController as PanelAttendanceController;
use App\Http\Controllers\Api\Panel\DashboardController as PanelDashboardController;
use App\Http\Controllers\Api\Panel\ReportController as PanelReportController;
use App\Http\Controllers\Api\Panel\ShiftTransferRequestController as PanelShiftTransferRequestController;
use App\Http\Controllers\Api\SectorController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\ShiftTransferRequestController;
use App\Http\Controllers\Api\TransferSettingController;
use App\Http\Controllers\Api\UnavailabilityController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        // Limite por IP contra força bruta de senha e abuso do envio de e-mails.
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('login', [AuthController::class, 'login']);
            Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
            Route::post('reset-password', [AuthController::class, 'resetPassword']);
        });
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::post('change-password', [AuthController::class, 'changePassword']);
            Route::post('fcm-token', [AuthController::class, 'saveFcmToken']);
            Route::delete('fcm-token', [AuthController::class, 'removeFcmToken']);
            Route::post('account-deletion', [AuthController::class, 'requestAccountDeletion'])
                ->middleware('throttle:3,1');
        });
    });

    Route::middleware('auth:sanctum')->group(function () {

        // Broadcasting – autenticação de canais privados via Bearer token (Flutter/Reverb)
        Route::post('broadcasting/auth', function (Request $request) {
            return Broadcast::auth($request);
        });

        // Users
        Route::middleware('admin')->group(function () {
            Route::get('users', [UserController::class, 'index']);
            Route::post('users', [UserController::class, 'store']);
            Route::put('users/{id}', [UserController::class, 'update']);
            Route::delete('users/{id}', [UserController::class, 'destroy']);
        });
        Route::middleware('self_or_admin')->group(function () {
            Route::get('users/{id}', [UserController::class, 'show']);
            Route::patch('users/{id}/complete-profile', [UserController::class, 'completeProfile']);
            Route::patch('users/{id}/tutorial-seen', [UserController::class, 'markTutorialSeen']);
            Route::middleware('throttle:20,1')->group(function () {
                Route::post('users/{id}/face', [UserController::class, 'enrollFace']);
                Route::post('users/{id}/verify-face', [UserController::class, 'verifyFace']);
            });
        });

        // Valores de plantão por faixa
        Route::middleware('admin')->group(function () {
            Route::get('users/{id}/rates', [UserController::class, 'rates']);
            Route::put('users/{id}/rates', [UserController::class, 'updateRates']);
        });

        // Sectors
        Route::middleware('admin')->group(function () {
            Route::get('sectors', [SectorController::class, 'index']);
            Route::post('sectors', [SectorController::class, 'store']);
            Route::put('sectors/{id}', [SectorController::class, 'update']);
            Route::patch('sectors/{id}/status', [SectorController::class, 'updateStatus']);
        });

        // Shifts
        Route::get('shifts', [ShiftController::class, 'index']);
        Route::get('shifts/collaborator/{userId}', [ShiftController::class, 'byCollaborator']);
        Route::get('shifts/{id}', [ShiftController::class, 'show']);
        Route::middleware('admin')->group(function () {
            Route::post('shifts/preview-value', [ShiftController::class, 'previewValue']);
            Route::post('shifts', [ShiftController::class, 'store']);
            Route::put('shifts/{id}', [ShiftController::class, 'update']);
            Route::delete('shifts/{id}', [ShiftController::class, 'destroy']);
            Route::patch('shifts/{id}/status', [ShiftController::class, 'updateStatus']);
        });

        // Check Records
        Route::post('check-records', [CheckRecordController::class, 'store']);
        Route::get('check-records/shift/{shiftId}', [CheckRecordController::class, 'byShift']);
        Route::post('shifts/{id}/retroactive-attendance', [CheckRecordController::class, 'retroactiveAttendance']);
        Route::middleware('admin')->group(function () {
            Route::get('check-records', [CheckRecordController::class, 'index']);
            Route::post('shifts/{id}/manual-attendance', [CheckRecordController::class, 'manualAttendance']);
        });

        // Handovers
        Route::get('handovers', [HandoverController::class, 'index']);
        Route::post('handovers', [HandoverController::class, 'store']);
        Route::get('handovers/{id}', [HandoverController::class, 'show']);
        Route::patch('handovers/{id}/receive', [HandoverController::class, 'receive']);

        Route::post('/handovers/plant-reformulate', \App\Http\Controllers\PlantReformulatorController::class)
            ->middleware('throttle:20,1');

        // Unavailability
        Route::get('unavailability', [UnavailabilityController::class, 'index']);
        Route::post('unavailability', [UnavailabilityController::class, 'store']);
        Route::get('unavailability/{id}', [UnavailabilityController::class, 'show']);
        Route::put('unavailability/{id}', [UnavailabilityController::class, 'update']);
        Route::patch('unavailability/{id}/submit', [UnavailabilityController::class, 'submit']);
        Route::middleware('admin')->patch('unavailability/{id}/approve', [UnavailabilityController::class, 'approve']);
        Route::middleware('admin')->patch('unavailability/{id}/reject', [UnavailabilityController::class, 'reject']);

        // Shift Transfer Requests
        Route::get('shift-transfer-requests', [ShiftTransferRequestController::class, 'index']);
        Route::get('shift-transfer-requests/candidates', [ShiftTransferRequestController::class, 'candidates']);
        Route::post('shift-transfer-requests', [ShiftTransferRequestController::class, 'store']);
        Route::patch('shift-transfer-requests/{id}/accept', [ShiftTransferRequestController::class, 'accept']);
        Route::patch('shift-transfer-requests/{id}/reject', [ShiftTransferRequestController::class, 'reject']);
        Route::patch('shift-transfer-requests/{id}/cancel', [ShiftTransferRequestController::class, 'cancel']);
        Route::middleware('admin')->patch('shift-transfer-requests/{id}/admin-cancel', [ShiftTransferRequestController::class, 'adminCancel']);

        // Transfer Window Settings
        Route::get('settings/transfer-window', [TransferSettingController::class, 'show']);
        Route::middleware('admin')->put('settings/transfer-window', [TransferSettingController::class, 'update']);

        // Financial Tasks
        Route::middleware('admin')->group(function () {
            Route::get('financial-tasks', [FinancialTaskController::class, 'index']);
            Route::post('financial-tasks', [FinancialTaskController::class, 'store']);
            Route::put('financial-tasks/{id}', [FinancialTaskController::class, 'update']);
            Route::delete('financial-tasks/{id}', [FinancialTaskController::class, 'destroy']);
            Route::get('financial-tasks/occurrences', [FinancialTaskController::class, 'occurrences']);
            Route::patch('financial-tasks/occurrences/{id}/complete', [FinancialTaskController::class, 'complete']);
        });

        // Hours Demand
        Route::middleware('admin')->group(function () {
            Route::get('hours-demand', [HoursDemandController::class, 'index']);
            Route::post('hours-demand', [HoursDemandController::class, 'store']);
            Route::put('hours-demand/{id}', [HoursDemandController::class, 'update']);
            Route::delete('hours-demand/{id}', [HoursDemandController::class, 'destroy']);
            Route::get('hours-demand/calculate', [HoursDemandController::class, 'calculate']);
        });

        // Notifications
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::patch('notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::patch('notifications/{id}/read', [NotificationController::class, 'markRead']);

        // Alerts
        Route::get('alerts', [AlertController::class, 'index']);
        Route::get('alerts/{id}', [AlertController::class, 'show']);
        Route::middleware('admin')->group(function () {
            Route::post('alerts', [AlertController::class, 'store']);
            Route::put('alerts/{id}', [AlertController::class, 'update']);
            Route::delete('alerts/{id}', [AlertController::class, 'destroy']);
        });

        // Painel gerencial web (apenas admin)
        Route::middleware('admin')->prefix('panel')->group(function () {
            Route::get('dashboard', [PanelDashboardController::class, 'index']);
            Route::get('attendance', [PanelAttendanceController::class, 'index']);
            Route::get('reports/overview', [PanelReportController::class, 'overview']);
            Route::get('reports/professionals/{id}', [PanelReportController::class, 'professional']);
            Route::get('reports/monthly', [PanelReportController::class, 'monthly']);
            Route::get('reports/detailed', [PanelReportController::class, 'detailed']);
            Route::get('reports/absences', [PanelReportController::class, 'absences']);
            Route::get('reports/pendencies', [PanelReportController::class, 'pendencies']);
            Route::get('shift-transfer-requests', [PanelShiftTransferRequestController::class, 'index']);
        });

        // Face Recognition (Rekognition) — cadastro de face (apenas admin)
        Route::middleware('admin')->post('employees/{employee}/face', [FaceRecognitionController::class, 'enrollFace']);

        // Timeclock punch (totem) — identifica o funcionário pelo rosto. Exige
        // sessão de admin no dispositivo: aberta, a rota permitia descobrir
        // dados de qualquer pessoa cadastrada a partir de uma foto.
        Route::middleware(['admin', 'throttle:30,1'])
            ->post('timeclock/punch', [FaceRecognitionController::class, 'punch']);
    });
});
