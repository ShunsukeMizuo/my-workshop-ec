<?php
declare(strict_types=1);

require_once __DIR__ . '/../part2/WorkshopOrderTestCase.php';

final class CouponRulesTest extends WorkshopOrderTestCase
{
    public function testSakeIsNotDiscounted(): void
    {
        $cart = [7 => 3];
        $id = createOrder(1, $cart, bin2hex(random_bytes(16)), cartSignature(cartRows($cart)), '見本のお届け先', '', '', false, 'SANUKI10');
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();
        self::assertSame(6600, (int) $order['subtotal']);
        self::assertSame(0, (int) $order['discount'], 'お酒は値引きしない');
        self::assertSame(6600, orderConfirmation(1, $order)['total']);
    }

    public function testOrderWithoutCouponIsNotDiscounted(): void
    {
        $order = $this->placeOrder([9 => 1, 1 => 1]);
        self::assertSame(0, (int) $order['discount']);
        self::assertSame(0, (int) $order['shipping'], '値引きがなければ5,480円で送料無料');
        self::assertSame(5480, orderConfirmation(1, $order)['total']);
    }

    public function testUnknownCouponIsRejectedWithoutChangingStock(): void
    {
        $cart = [1 => 2];
        $before = (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn();
        try {
            createOrder(1, $cart, bin2hex(random_bytes(16)), cartSignature(cartRows($cart)), '見本のお届け先', '', '', false, 'SANUKI20');
            self::fail('誤ったクーポンコードで注文できてしまった');
        } catch (DomainException $e) {
            self::assertSame('クーポンコードが正しくありません。', $e->getMessage());
        }
        self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn(), '注文が作られていない');
        self::assertSame($before, (int) query('SELECT stock FROM products WHERE id=1')->fetchColumn(), '在庫が変わっていない');
    }

    public function testCouponCodeIsNormalized(): void
    {
        self::assertSame(COUPON_CODE, normalizeCoupon(' sanuki10 '));
    }
}
