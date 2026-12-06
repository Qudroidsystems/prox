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
        return new Envelope(subject: $this->renewal ? 'Your SOLEDAYO Xpro updates are renewed' : 'Your SOLEDAYO Xpro licence key');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.license');
    }
}
