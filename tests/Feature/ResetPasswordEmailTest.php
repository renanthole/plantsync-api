<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class ResetPasswordEmailTest extends TestCase
{
    public function test_reset_password_email_is_in_portuguese(): void
    {
        $user = new User(['name' => 'Maria', 'email' => 'maria@example.com']);

        $mail = (new ResetPassword('token-123'))->toMail($user);
        $html = view($mail->view, $mail->viewData)->render();

        $this->assertSame('Redefinição de senha - MovGuard', $mail->subject);
        $this->assertStringContainsString('Olá, <strong>'.$user->name.'</strong>!', $html);
        $this->assertStringContainsString('Redefinir senha', $html);
        $this->assertStringContainsString('expira em 60 minutos', $html);
        $this->assertStringContainsString('token-123', $html);
    }
}
