<?php

namespace App\Mail;

use App\Models\ConnectionLead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public ConnectionLead $lead;
    public string $companyName;
    public string $trackUrl;

    public function __construct(ConnectionLead $lead, string $trackUrl, string $companyName = 'ABSNET Broadband')
    {
        $this->lead = $lead;
        $this->trackUrl = $trackUrl;
        $this->companyName = $companyName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Booking Confirmed ({$this->lead->booking_code}) - {$this->companyName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-confirmation',
        );
    }
}
