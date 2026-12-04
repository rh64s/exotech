<?php

use App\Enums\OrderStatus;
use App\Models\User;
use App\Notifications\OrderPlaced;
use App\Notifications\OrderStatusChanged;
use App\Notifications\SupportReplied;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

test('transactional mail renders the shared template and links to the client page', function (
    Notification $notification,
    string $subject,
    string $body,
    string $routeName,
) {
    expect($notification)->toBeInstanceOf(ShouldQueue::class);

    $mail = $notification->toMail(new User);
    expect($mail->subject)->toBe($subject);
    expect($mail->render()->toHtml())->toContain($body, route($routeName, 42), 'Команда «Экзотех»');
})->with([
    'order received' => [new OrderPlaced(42, 3, '315.87'), 'Заявка №42 получена', 'Стоимость: 315.87 ₽.', 'orders.show'],
    'order status changed' => [new OrderStatusChanged(42, OrderStatus::IN_PROGRESS), 'Статус заявки №42 изменился', 'Новый статус: В работе.', 'orders.show'],
    'support replied' => [new SupportReplied(42), 'Поддержка ответила на обращение №42', 'Ответ доступен в переписке.', 'chats.show'],
]);
