<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A short, friendly reminder: updates ending, or a trial ending. */
class ReminderMail extends Mailable
{
    public function __construct(public string $heading, public string $body, public string $button, public string $url, public string $subjectLine)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.reminder');
    }
}
