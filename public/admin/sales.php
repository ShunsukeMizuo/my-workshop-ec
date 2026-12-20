<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
// 金額は注文時に税込で保存されている（subtotal・shipping・gift_fee・discount）。
// お客様の住所や決済情報は扱わないため、集計に必要な列だけを読む。
$rows = query(
    "SELECT DATE_FORMAT(ordered_at, '%Y-%m') AS month,
            COUNT(*) AS orders,
            SUM(subtotal) AS subtotal,
            SUM(shipping) AS shipping,
            SUM(gift_fee) AS gift_fee,
            SUM(discount) AS discount
     FROM orders
     GROUP BY month
     ORDER BY month DESC",
)->fetchAll();
pageStart('月別売上');
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<p class="kicker">店舗管理</p>
<h1>月別売上</h1>
<p>注文日で月ごとに集計しています。金額はすべて税込です。</p>
<?php if (!$rows): ?>
<p>まだ注文はありません。</p>
<?php else: ?>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th>月</th>
                <th>注文件数</th>
                <th>商品合計</th>
                <th>送料合計</th>
                <th>包装料合計</th>
                <th>クーポン値引き合計</th>
                <th>お支払い合計</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row):
                $subtotal = (int) $row['subtotal'];
                $shipping = (int) $row['shipping'];
                $giftFee = (int) $row['gift_fee'];
                $discount = (int) $row['discount'];
                [$year, $month] = explode('-', (string) $row['month']);
            ?>
            <tr>
                <td><?= h($year) ?>年<?= (int) $month ?>月</td>
                <td><?= (int) $row['orders'] ?>件</td>
                <td><?= yen($subtotal) ?></td>
                <td><?= yen($shipping) ?></td>
                <td><?= yen($giftFee) ?></td>
                <td>−<?= yen($discount) ?></td>
                <td><?= yen($subtotal + $shipping + $giftFee - $discount) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php pageEnd(); ?>
