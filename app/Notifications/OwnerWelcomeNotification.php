<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email de bienvenida al dueño de una barbería nueva, con el link para crear
 * su contraseña (misma pantalla que "olvidé mi contraseña").
 */
class OwnerWelcomeNotification extends Notification
{
    public function __construct(public string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);

        $minutes = config('auth.passwords.'.config('fortify.passwords').'.expire');

        return (new MailMessage)
            ->subject('Tu cuenta en '.config('app.name').' está lista')
            ->greeting('¡Hola, '.$notifiable->name.'!')
            ->line('Ya creamos la cuenta de '.$notifiable->barbershop?->name.'. Para entrar al panel, creá tu contraseña:')
            ->action('Crear mi contraseña', $url)
            ->line('El link vence en '.$minutes.' minutos. Si vence, pedinos que te lo reenviemos o usá "Olvidé mi contraseña" en la pantalla de ingreso.');
    }
}
