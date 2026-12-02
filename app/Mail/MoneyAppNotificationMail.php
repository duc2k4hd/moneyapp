<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class MoneyAppNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $subjectText,
        public readonly string $bodyText,
        public readonly ?string $actionUrl = null,
        public readonly bool $privacyMode = true,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.config('moneyapp.brand_name', 'Money App').'] '.$this->subjectText,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notification',
        );
    }
}
