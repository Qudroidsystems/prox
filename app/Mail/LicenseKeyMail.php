<?php

namespace App\Mail;

use App\Models\License;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LicenseKeyMail extends Mailable
{
    public function __construct(public License $license, public bool $renewal = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->renewal ? "Your {$this->license->productName()} updates are renewed" : "Your {$this->license->productName()} licence key");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.license');
    }
}
