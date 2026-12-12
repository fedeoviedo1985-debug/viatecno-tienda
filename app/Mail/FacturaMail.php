<?php

namespace App\Mail;

use App\Models\Factura;
use App\Support\Arca\FacturaPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Envío de la factura electrónica al cliente, con el PDF adjunto. */
class FacturaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Factura $factura)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Tu factura de la compra {$this->factura->pedido->numero} — Via Tecno",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.factura');
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => FacturaPdf::generar($this->factura), FacturaPdf::nombreArchivo($this->factura))
                ->withMime('application/pdf'),
        ];
    }
}
