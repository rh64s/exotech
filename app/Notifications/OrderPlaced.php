<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlaced extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $orderId, public int $quantity, public string $price) {}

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
            ->subject("Заявка №{$this->orderId} получена")
            ->markdown('mail.template_mail', [
                'title' => "Заявка №{$this->orderId} получена",
                'body' => "Заявка принята на рассмотрение. Количество сборок: {$this->quantity}. Стоимость: {$this->price} ₽.",
                'actionUrl' => route('orders.show', $this->orderId),
                'actionLabel' => 'Открыть заявку',
            ]);
    }
}
