<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetLinkNotification extends Notification
{
    public function __construct(
        private readonly string $resetUrl,
        private readonly int $expiresInMinutes,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Restablece tu contraseña de TuAlerta')
            ->greeting('Hola,')
            ->line('Un administrador inició un restablecimiento asistido para tu cuenta.')
            ->action('Crear contraseña nueva', $this->resetUrl)
            ->line("El enlace vence en {$this->expiresInMinutes} minutos y solo puede utilizarse una vez.")
            ->line('Si no esperabas esta ayuda, puedes ignorar este mensaje; tu contraseña no cambiará hasta que completes el formulario.');
    }
}
