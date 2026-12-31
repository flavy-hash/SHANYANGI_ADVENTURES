<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Support\QuotePdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sends an invoice to the customer with the PDF attached.
 */
class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Invoice '.$this->invoice->reference.' from Shanyangi Adventures',
            replyTo: array_filter([config('site.email')]),
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.invoice');
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => QuotePdf::output($this->invoice), $this->invoice->pdfFilename())->withMime('application/pdf'),
        ];
    }
}
