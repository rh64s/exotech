<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ExpertAccountCreated extends Mailable
{
    public function __construct(#[\SensitiveParameter] private readonly string $password) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Ваш аккаунт эксперта в «Экзотех»',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.template_mail',
            with: [
                'title' => 'Аккаунт эксперта создан',
                'body' => "Ваш пароль для входа: {$this->password}. После входа рекомендуем сменить пароль в профиле.",
                'actionUrl' => route('login'),
                'actionLabel' => 'Войти',
            ],
        );
    }
}
