<?php

namespace App\Mail;

use App\Models\Vacancy;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VacancyNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly array $vacancies) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'HirePath — Yeni PHP/Laravel Vakansiyaları',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.vacancy-notification',
            with: ['vacancies' => $this->vacancies],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
