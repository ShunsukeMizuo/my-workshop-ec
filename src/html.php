<?php
declare(strict_types=1);

// 画面出力の小さな関数。セッションやヘッダーに触れないので、テストからも読み込める。

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function yen(int $amount): string
{
    return '¥' . number_format($amount);
}
