<?php

namespace App\Mail;

use App\Models\Pedido;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PedidoNuevoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Pedido $pedido)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Nuevo pedido {$this->pedido->numero} — " . \Illuminate\Support\Str::title($this->pedido->razon_social),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.pedido-nuevo');
    }
}
