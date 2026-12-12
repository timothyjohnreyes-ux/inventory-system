<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StockLevelAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $productName,
        public string $sku,
        public int $quantity,
        public int $reorderLevel,
        public string $status
    ) {}

    public function envelope(): Envelope
    {
        $label = $this->status === 'out_of_stock' ? 'Out of Stock' : 'Low Stock';

        return new Envelope(
            subject: config('app.name').' - '.$label.' Alert: '.$this->productName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.stock-level-alert',
            text: 'emails.stock-level-alert-text',
        );
    }
}
