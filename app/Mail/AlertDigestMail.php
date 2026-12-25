<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class AlertDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, array{title: string, message: string, url: string|null}>  $alerts
     */
    public function __construct(
        public User $owner,
        public Collection $alerts,
    ) {}

    public function envelope(): Envelope
    {
        $count = $this->alerts->count();

        return new Envelope(
            subject: $count === 1
                ? 'Taxi Manager : 1 alerte sur votre espace'
                : 'Taxi Manager : '.$count.' alertes sur votre espace',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.alert-digest',
        );
    }
}
