<?php
declare(strict_types=1);

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

function shippingFee(int $subtotal): int
{
    return $subtotal >= 5000 ? 0 : 880;
}

const COUPON_CODE = 'SANUKI10';

function normalizeCoupon(string $code): string
{
    return strtoupper(trim($code));
}

// SANUKI10 は1注文に1枚。お酒を除いた商品の税込合計の10%を値引きし、1円未満は切り捨てる。
// 送料・包装料は値引きしない。$rows は cartRows() の戻り値。
function couponDiscount(array $rows, string $coupon): int
{
    if ($coupon === '') {
        return 0;
    }
    if ($coupon !== COUPON_CODE) {
        throw new DomainException('クーポンコードが正しくありません。');
    }
    $eligible = 0;
    foreach ($rows as $row) {
        if ($row['tax_class'] !== 'お酒') {
            $eligible += $row['unit'] * $row['quantity'];
        }
    }
    return intdiv($eligible, 10);
}

// のし付きギフト包装は商品数にかかわらず1注文1回、税込330円（税抜300円・税率10%）。
function giftWrapFee(bool $wrap): int
{
    return $wrap ? unitPrice(300, '雑貨') : 0;
}
