<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $otpCode;
    public string $applicantName;
    public string $companyName;

    public function __construct(string $otpCode, string $applicantName = 'Customer', string $companyName = 'ABSNET Broadband')
    {
        $this->otpCode = $otpCode;
        $this->applicantName = $applicantName;
        $this->companyName = $companyName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Email Verification Code {$this->otpCode} - {$this->companyName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-otp',
        );
    }
}
