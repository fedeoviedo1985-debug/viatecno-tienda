<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Mail de recupero de contraseña para un cliente mayorista. Va por el mailer
// configurado (Brevo en prod) desde noreply@tecnocel.com.ar.
class RecuperarClaveCliente extends Notification
{
    public function __construct(public string $token) {}

    /** @return array<int,string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('recuperar.clave', ['token' => $this->token, 'cod' => $notifiable->cod_client]);

        return (new MailMessage)
            ->subject('Recuperá tu contraseña — VIA TECNO')
            ->greeting('Hola ' . $notifiable->razon_social)
            ->line('Pediste restablecer la contraseña de tu cuenta mayorista (cliente N° ' . $notifiable->cod_client . ').')
            ->action('Crear una contraseña nueva', $url)
            ->line('El enlace vence en 60 minutos.')
            ->line('Si no lo pediste, ignorá este mail: tu contraseña sigue igual.')
            ->salutation('Equipo de VIA TECNO');
    }
}
