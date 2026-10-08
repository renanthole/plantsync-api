<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;

/**
 * Diagnóstico de entrega de push: envia uma notificação de teste para o
 * aparelho registrado de um usuário e mostra a resposta do FCM.
 */
class SendTestPushCommand extends Command
{
    protected $signature = 'notifications:test {email : E-mail do usuário}';

    protected $description = 'Envia um push de teste para o aparelho do usuário e mostra o resultado do FCM';

    private const HINTS = [
        'NO_TOKEN'               => 'O usuário não tem token FCM registrado. Peça para abrir o app logado, permitir notificações e tentar de novo.',
        'UNREGISTERED'           => 'O token não é mais válido (app removido ou reinstalado). Ele foi apagado; o app registra um novo ao abrir.',
        'THIRD_PARTY_AUTH_ERROR' => 'A Apple recusou o envio: confira a chave APNs (.p8), o Key ID e o Team ID em Firebase > Configurações do projeto > Cloud Messaging.',
        'SENDER_ID_MISMATCH'     => 'O token pertence a outro projeto Firebase (build com GoogleService-Info.plist/google-services.json de outro projeto).',
        'INVALID_ARGUMENT'       => 'Token ou payload inválido.',
    ];

    public function handle(NotificationService $notifications): int
    {
        $user = User::where('email', mb_strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->error('Usuário não encontrado.');

            return self::FAILURE;
        }

        $this->line('Token: ' . ($user->fcm_token ? substr($user->fcm_token, 0, 16) . '…' : '(nenhum)'));

        $error = $notifications->sendTestPush($user);

        if ($error === null) {
            $this->info('FCM aceitou o envio. Se não chegar no aparelho, verifique as permissões de notificação do app.');

            return self::SUCCESS;
        }

        $this->error("FCM recusou: {$error}");
        if ($hint = self::HINTS[$error] ?? null) {
            $this->line($hint);
        }

        return self::FAILURE;
    }
}
