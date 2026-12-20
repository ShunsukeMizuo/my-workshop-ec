<?php
declare(strict_types=1);

function orderConfirmation(int $viewerId, array $order): ?array
{
    if ($viewerId < 1) {
        return null;
    }

    return [
        'order' => $order,
        // 見本の履歴注文には gift_fee・discount が無いので包装なし・値引きなしとして扱う。
        'total' => $order['subtotal'] + $order['shipping'] + (int) ($order['gift_fee'] ?? 0)
            - (int) ($order['discount'] ?? 0),
        'delivery_note' => $order['note'],
    ];
}
