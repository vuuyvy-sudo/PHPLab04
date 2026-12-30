<?php
declare(strict_types=1);
// Chạy bằng terminal:  php tests/ticket_pricing_check.php
// Thử 3 class TicketPricing (quy tắc T01–T03) mà KHÔNG cần web server hay database.

date_default_timezone_set('Asia/Ho_Chi_Minh');
require __DIR__ . '/../app/models/Event.php';
foreach (['TicketPricing', 'StandardPricing', 'EarlyBirdPricing', 'GroupPricing', 'Tickets'] as $class) {
    require __DIR__ . "/../app/services/tickets/$class.php";
}

/** Sự kiện thử: chỉ quan tâm thời điểm, sức chứa và giá. */
function event(string $when, int $capacity, int $price): Event
{
    return new Event('Sự kiện thử', 'Mô tả đủ mười ký tự.', 'academic', 'Phòng Lab',
                     new DateTimeImmutable($when), $capacity, $price);
}

// [mô tả, sự kiện, các vé mong đợi: mã => giá]
$cases = [
    ['Còn 30 ngày, 60 chỗ, 100.000 đ', event('+30 days', 60, 100000), ['standard' => 100000, 'early' => 80000, 'group' => 90000]],
    ['Còn 3 ngày, 150 chỗ, 30.000 đ',  event('+3 days', 150, 30000),  ['standard' => 30000, 'group' => 27000]],
    ['Còn 5 ngày, 2 chỗ, 20.000 đ',    event('+5 days', 2, 20000),    ['standard' => 20000]],
    ['Còn 14 ngày, 200 chỗ, miễn phí', event('+14 days', 200, 0),     ['standard' => 0]],
    ['Biên: 7 ngày + 1 phút, 19 chỗ',  event('+7 days +1 minute', 19, 50000), ['standard' => 50000, 'early' => 40000]],
    ['Biên: 7 ngày - 1 phút, 20 chỗ',  event('+7 days -1 minute', 20, 50000), ['standard' => 50000, 'group' => 45000]],
];

$fail = 0;
foreach ($cases as [$label, $event, $expected]) {
    // Đa hình: gọi price() mà không cần biết đang cầm class vé nào.
    $actual = array_map(fn(TicketPricing $t) => $t->price($event), Tickets::availableFor($event));
    $ok = $actual === $expected;
    $fail += $ok ? 0 : 1;
    echo ($ok ? 'PASS' : 'FAIL') . "  $label → " . json_encode($actual) . "\n";
}
$ok = Tickets::find('vip') === null;
$fail += $ok ? 0 : 1;
echo ($ok ? 'PASS' : 'FAIL') . "  Tickets::find('vip') → null (whitelist)\n";

echo $fail === 0 ? "\nTất cả PASS\n" : "\n$fail kiểm tra FAIL\n";
exit($fail === 0 ? 0 : 1);
