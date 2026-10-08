<?php

namespace App\Actions\Users;

use App\Enums\NotificationType;
use App\Models\User;
use App\Services\FaceRecognitionService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

/**
 * Pedido de exclusão de conta feito pelo próprio usuário (exigência da
 * App Store e do Google Play).
 *
 * A conta é desativada e a sessão encerrada na hora, e os dados biométricos
 * são apagados imediatamente. A exclusão definitiva fica com o administrador,
 * porque registros de ponto e escalas têm prazo legal de guarda.
 */
class RequestAccountDeletionAction
{
    public function __construct(
        private readonly FaceRecognitionService $faceRecognitionService,
        private readonly NotificationService $notificationService,
    ) {}

    public function execute(User $user): void
    {
        try {
            $this->faceRecognitionService->removeFace($user);
        } catch (\Throwable $e) {
            // Mantém o FaceId para nova tentativa pelo administrador.
            Log::warning('[AccountDeletion] falha ao remover biometria', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
        }

        $user->forceFill([
            'deletion_requested_at' => now(),
            'is_active'             => false,
            'fcm_token'             => null,
            'face_embedding'        => null,
            'biometric_consent_at'  => null,
        ])->save();

        $user->tokens()->delete();

        $this->notificationService->sendToAdmins(NotificationType::AccountDeletionRequested, [
            'title'   => 'Pedido de exclusão de conta',
            'message' => "{$user->name} solicitou a exclusão da conta. A conta foi desativada e a biometria removida; conclua a exclusão no painel.",
        ]);
    }
}
