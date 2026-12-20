<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../../src/order-detail.php';

// 注文確認ページ（public/order.php）と同じ手順で、データの取得から画面の HTML までを確かめる。
// テスト用の orders は空から始まるので、新しい注文の ID は見本注文の ID（1〜3、1001〜…）と重なる。
final class OrderConfirmationAccessTest extends WorkshopOrderTestCase
{
    private const MEMBER_A = ['id' => 1, 'email' => 'member-a@example.test', 'name' => '会員A'];
    private const MEMBER_B = ['id' => 2, 'email' => 'member-b@example.test', 'name' => '会員B'];
    private const MEMBER_C = ['id' => 3, 'email' => 'member-c@example.test', 'name' => '会員C'];
    private const OTHER_MEMBER = ['id' => 10, 'email' => 'member-10@example.test', 'name' => '会員10'];

    public static function sampleOrderViewers(): array
    {
        return [
            '会員Aは自分の見本注文 #1 を開ける' => [self::MEMBER_A, 1, '会員A'],
            '会員Aは自分の見本注文 #1001 を開ける' => [self::MEMBER_A, 1001, '会員A'],
            '会員Bは自分の見本注文 #2 を開ける' => [self::MEMBER_B, 2, '会員B'],
            '会員Aは会員Bの見本注文 #2 を開けない' => [self::MEMBER_A, 2, null],
            '会員Aは会員Cの見本注文 #1003 を開けない' => [self::MEMBER_A, 1003, null],
            '会員Cは会員Aの見本注文 #4001 を開けない' => [self::MEMBER_C, 4001, null],
            '見本会員以外は見本注文 #1 を開けない' => [self::OTHER_MEMBER, 1, null],
            'メールアドレスが違えば見本注文 #1 を開けない' => [['email' => 'someone@example.test'] + self::MEMBER_A, 1, null],
        ];
    }

    #[DataProvider('sampleOrderViewers')]
    public function testOnlyOwnerCanOpenSampleOrder(array $viewer, int $orderId, ?string $customer): void
    {
        $html = $this->renderOrderPage($viewer, $orderId);
        if ($customer === null) {
            self::assertNull($html, '注文が見つからない（404）');
            return;
        }
        self::assertNotNull($html);
        self::assertStringContainsString('ご注文者　' . $customer, $html);
    }

    public static function sampleNotes(): array
    {
        return [
            '#2 全体が b タグ' => [self::MEMBER_B, 2, '&lt;b&gt;不在時は宅配ボックスへ&lt;/b&gt;'],
            '#3 途中に b タグ' => [self::MEMBER_C, 3, '受け取りは&lt;b&gt;午前中&lt;/b&gt;を希望します'],
            '#1001 先頭に b タグ' => [self::MEMBER_A, 1001, '&lt;b&gt;割れ物注意&lt;/b&gt;でお願いします'],
        ];
    }

    #[DataProvider('sampleNotes')]
    public function testSampleOrderNoteShowsTagsAsText(array $viewer, int $orderId, string $expected): void
    {
        $html = (string) $this->renderOrderPage($viewer, $orderId);
        self::assertStringContainsString('配送メモ　' . $expected . '</p>', $html);
        self::assertStringNotContainsString('<b>', $this->noteLine($html), 'メモのタグが要素として出力されていない');
    }

    public function testOnlyOwnerCanOpenNewOrder(): void
    {
        $id = $this->createOrderWithNote(self::MEMBER_A, '');
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();

        self::assertNotNull($this->renderOrderPage(self::MEMBER_A, $id), '注文した会員Aは開ける');
        foreach ([self::MEMBER_B, self::MEMBER_C, self::OTHER_MEMBER] as $viewer) {
            $html = $this->renderOrderPage($viewer, $id);
            self::assertStringNotContainsString('見本のお届け先', (string) $html, $viewer['name'] . 'には会員Aの注文が見えない');
            self::assertNull(orderConfirmation($viewer['id'], $order), $viewer['name'] . 'には合計も組み立てない');
        }
    }

    public function testNewOrderNoteShowsTagsAsText(): void
    {
        $note = '<b>割れ物注意</b> &lt;そのまま&gt; <script>alert(1)</script>';
        $id = $this->createOrderWithNote(self::MEMBER_A, $note);

        $html = (string) $this->renderOrderPage(self::MEMBER_A, $id);
        self::assertStringContainsString(
            '配送メモ　&lt;b&gt;割れ物注意&lt;/b&gt; &amp;lt;そのまま&amp;gt; &lt;script&gt;alert(1)&lt;/script&gt;</p>',
            $html,
            '入力した文字がそのまま見える（1回だけエスケープ）',
        );
        self::assertStringNotContainsString('<b>', $this->noteLine($html));
    }

    public function testNewOrderWithoutNoteDoesNotShowSampleNote(): void
    {
        $id = $this->createOrderWithNote(self::MEMBER_A, '');
        self::assertArrayHasKey($id, workshopOrderArchive()['orders'], '見本注文と ID が重なる状況を確かめている');

        $html = (string) $this->renderOrderPage(self::MEMBER_A, $id);
        self::assertStringContainsString('見本のお届け先', $html, 'DB の注文を表示している');
        self::assertStringNotContainsString('配送メモ', $html, 'メモなしの注文に見本のメモを出さない');
    }

    private function createOrderWithNote(array $member, string $note): int
    {
        $cart = [1 => 1];
        return createOrder($member['id'], $cart, bin2hex(random_bytes(16)), cartSignature(cartRows($cart)), '見本のお届け先', '', $note);
    }

    // public/order.php と同じ手順でページ本文を組み立てる。開けない注文なら null。
    private function renderOrderPage(array $member, int $orderId): ?string
    {
        $order = loadOrderDetail($member, $orderId);
        $confirmation = $order === null ? null : orderConfirmation((int) $member['id'], $order);
        if ($confirmation === null) {
            return null;
        }
        $noteHtml = orderNoteHtml($confirmation['delivery_note']);
        ob_start();
        require __DIR__ . '/../../templates/order-confirmation.php';
        return (string) ob_get_clean();
    }

    private function noteLine(string $html): string
    {
        self::assertSame(1, preg_match('~<p class="delivery-note">.*?</p>~su', $html, $match), '配送メモの行がある');
        return $match[0];
    }
}
