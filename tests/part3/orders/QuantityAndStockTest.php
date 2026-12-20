<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../../part2/WorkshopOrderTestCase.php';

/**
 * 数量と在庫：1注文につき同じ商品は10個まで。別の商品にはそれぞれの上限を適用する。
 * 在庫は注文確定時に減らす。在庫不足なら注文を受け付けず、在庫も変えない。
 *
 * 初期データの在庫：1 乾麺 50、2 半生 30、3 生うどん 10、8 うちわ 25。
 */
final class QuantityAndStockTest extends WorkshopOrderTestCase
{
    public static function acceptedCarts(): array
    {
        return [
            'Q1 同じ商品を上限の10個' => [[1 => 10], [1 => 40]],
            'Q2 別の商品をそれぞれ10個' => [[1 => 10, 2 => 10], [1 => 40, 2 => 20]],
            'Q3 3種類をそれぞれ10個' => [[1 => 10, 2 => 10, 8 => 10], [1 => 40, 2 => 20, 8 => 15]],
            'S1 在庫ちょうどの数量' => [[3 => 10], [3 => 0]],
        ];
    }

    #[DataProvider('acceptedCarts')]
    public function testOrderIsAcceptedAndStockIsReduced(array $cart, array $stockAfter): void
    {
        $order = $this->placeOrder($cart);

        self::assertSame(1, $this->orderCount());
        foreach ($cart as $id => $quantity) {
            self::assertSame(
                $quantity,
                (int) query('SELECT quantity FROM order_items WHERE order_id=? AND product_id=?', [$order['id'], $id])
                    ->fetchColumn(),
                "商品{$id}の注文数",
            );
        }
        self::assertSame($stockAfter, $this->stocks(array_keys($stockAfter)));
    }

    public static function rejectedCarts(): array
    {
        return [
            'Q4 同じ商品を11個' => [[1 => 11], []],
            'Q5 同じ商品を在庫内でも上限超えの30個' => [[2 => 30], []],
            'Q6 片方だけ上限超え（10個と11個）' => [[1 => 10, 2 => 11], []],
            'Q7 片方だけ上限超え（11個と1個）' => [[1 => 11, 8 => 1], []],
            'S2 在庫不足（在庫5に6個）' => [[1 => 6], [1 => 5]],
            'S3 片方だけ在庫不足' => [[1 => 3, 2 => 4], [2 => 3]],
        ];
    }

    #[DataProvider('rejectedCarts')]
    public function testOrderIsRejectedWithoutChangingStock(array $cart, array $stockOverride): void
    {
        foreach ($stockOverride as $id => $stock) {
            query('UPDATE products SET stock=? WHERE id=?', [$stock, $id]);
        }
        $before = $this->stocks(array_keys($cart));

        try {
            $this->placeOrder($cart);
            self::fail('注文を受け付けてはいけない');
        } catch (DomainException) {
            // 注文手続き画面は DomainException の内容をお客さまに表示する。
        }

        self::assertSame(0, $this->orderCount(), '注文が作られていない');
        self::assertSame(0, (int) query('SELECT COUNT(*) FROM order_items')->fetchColumn(), '注文明細が作られていない');
        self::assertSame($before, $this->stocks(array_keys($cart)), '在庫が変わっていない');
        self::assertSame([], glob($this->receipts . '/*') ?: [], '注文控えが残っていない');
    }

    private function orderCount(): int
    {
        return (int) query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    /** @return array<int, int> */
    private function stocks(array $ids): array
    {
        $stocks = [];
        foreach ($ids as $id) {
            $stocks[$id] = (int) query('SELECT stock FROM products WHERE id=?', [$id])->fetchColumn();
        }
        return $stocks;
    }
}
