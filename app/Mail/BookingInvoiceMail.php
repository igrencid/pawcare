<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $invoiceNumber;

    public function __construct(public Booking $booking)
    {
        $this->booking->loadMissing([
            'customer',
            'pet',
            'service',
        ]);

        $this->invoiceNumber = 'INV-PC-'
            . str_pad((string) $this->booking->id, 5, '0', STR_PAD_LEFT);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Invoice pembayaran PawCare ' . $this->invoiceNumber,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-invoice',
        );
    }

    public function attachments(): array
    {
        return [
            \Illuminate\Mail\Mailables\Attachment::fromData(
                fn () => app(\App\Services\InvoiceService::class)
                    ->pdf($this->booking),
                $this->invoiceNumber.'.pdf'
            )->withMime('application/pdf'),
        ];
    }
}
