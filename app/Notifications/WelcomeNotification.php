<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email de bienvenida a un usuario nuevo con el link para crear su
 * contraseña (misma pantalla que "olvidé mi contraseña"). El texto cambia
 * según sea dueño (HU-03) o barbero (HU-08).
 */
class WelcomeNotification extends Notification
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
        $barbershop = $notifiable->barbershop?->name;

        $intro = $notifiable->role === UserRole::Barber
            ? 'Te sumaron como barbero en '.$barbershop.'. Vas a poder ver tu agenda desde el celular. Para entrar, creá tu contraseña:'
            : 'Ya creamos la cuenta de '.$barbershop.'. Para entrar al panel, creá tu contraseña:';

        $whoResends = $notifiable->role === UserRole::Barber ? 'pedile a la barbería' : 'pedinos';

        return (new MailMessage)
            ->subject('Tu cuenta en '.config('app.name').' está lista')
            ->greeting('¡Hola, '.$notifiable->name.'!')
            ->line($intro)
            ->action('Crear mi contraseña', $url)
            ->line('El link vence en '.$minutes.' minutos. Si vence, '.$whoResends.' que te lo reenvíe o usá "Olvidé mi contraseña" en la pantalla de ingreso.');
    }
}
