<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Booking $booking,
        public readonly string $peristiwa,
        public readonly string $judul,
        public readonly string $pesan,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->judul,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<h2>'.e($this->judul).'</h2><p>'.e($this->pesan).'</p>',
        );
    }
}
