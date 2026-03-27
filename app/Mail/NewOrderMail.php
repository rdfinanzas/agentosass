<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewOrderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * El mensaje del pedido formateado
     *
     * @var string
     */
    public string $orderMessage;

    /**
     * El UID del pedido
     *
     * @var string
     */
    public string $orderUid;

    /**
     * Crear una nueva instancia del mensaje.
     */
    public function __construct(string $orderMessage, string $orderUid)
    {
        $this->orderMessage = $orderMessage;
        $this->orderUid = $orderUid;
    }

    /**
     * Obtener el sobre del mensaje.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🛒 Nuevo Pedido #{$this->orderUid}",
        );
    }

    /**
     * Obtener la definición del contenido del mensaje.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.new-order',
            text: 'emails.new-order-text',
            with: [
                'orderMessage' => $this->orderMessage,
                'orderUid' => $this->orderUid,
            ],
        );
    }

    /**
     * Obtener los archivos adjuntos del mensaje.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
