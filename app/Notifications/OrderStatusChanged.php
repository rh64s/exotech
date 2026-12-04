<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $orderId, public OrderStatus $status) {}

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
            ->subject("Статус заявки №{$this->orderId} изменился")
            ->markdown('mail.template_mail', [
                'title' => "Статус заявки №{$this->orderId} изменился",
                'body' => "Новый статус: {$this->status->toString()}.",
                'actionUrl' => route('orders.show', $this->orderId),
                'actionLabel' => 'Открыть заявку',
            ]);
    }
}
