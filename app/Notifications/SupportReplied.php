<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupportReplied extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $chatId) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Поддержка ответила на обращение №{$this->chatId}")
            ->markdown('mail.template_mail', [
                'title' => "Новый ответ в обращении №{$this->chatId}",
                'body' => 'Специалист поддержки ответил на ваше обращение. Ответ доступен в переписке.',
                'actionUrl' => route('chats.show', $this->chatId),
                'actionLabel' => 'Открыть переписку',
            ]);
    }
}
