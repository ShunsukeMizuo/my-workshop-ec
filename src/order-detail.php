<?php
declare(strict_types=1);
require_once __DIR__ . '/../database/review-orders.php';
require_once __DIR__ . '/html.php';

// 注文の持ち主だけに注文を返す。見本注文も、DBの注文も、ログイン中の会員の注文でなければ null。
function loadOrderDetail(array $member, int $orderId): ?array
{
    $memberId = (int) $member['id'];
    $order = query('SELECT * FROM orders WHERE id=? AND member_id=?', [$orderId, $memberId])->fetch();
    if (!$order) {
        $archive = workshopOrderArchive();
        $isWorkshopMember = ($archive['accounts'][$memberId] ?? null) === $member['email'];
        $sample = $isWorkshopMember ? ($archive['orders'][$orderId] ?? null) : null;
        return $sample !== null && $sample['member_id'] === $memberId ? $sample : null;
    }

    // DBに行がある注文は、会員が入力したメモをそのまま使う。
    $order['customer'] = $member['name'];
    $order['items'] = query('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id', [$orderId])->fetchAll();
    return $order;
}

// 配送メモはタグも含め、入力した内容をそのまま文字として表示する。
function orderNoteHtml(string $note): string
{
    return h($note);
}
