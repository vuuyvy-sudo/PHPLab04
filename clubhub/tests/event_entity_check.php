<?php
declare(strict_types=1);
// Chạy bằng terminal:  php tests/event_entity_check.php
// Thử class Event mà KHÔNG cần web server hay database.

date_default_timezone_set('Asia/Ho_Chi_Minh');
require __DIR__ . '/../app/models/Event.php';

$fail = 0;
function check(string $label, bool $ok): void
{
    global $fail;
    $fail += $ok ? 0 : 1;
    echo ($ok ? 'PASS' : 'FAIL') . "  $label\n";
}

/** Chạy $fn, trả về thông báo của InvalidArgumentException (null nếu không bị chặn). */
function blocked(callable $fn): ?string
{
    try {
        $fn();
        return null;
    } catch (InvalidArgumentException $ex) {
        return $ex->getMessage();
    }
}

$now   = new DateTimeImmutable();
$event = new Event('Hackathon 24h', 'Lập đội và xây dựng sản phẩm.', 'academic', 'Hội trường A',
                   $now->modify('+30 days'), 60, 100000, id: 1, registered: 2);

check('seatsLeft() = 60 - 2 = 58', $event->seatsLeft() === 58);
check('isFull() = false, hasStarted() = false', !$event->isFull() && !$event->hasStarted());
check('setPrice(-5) bị chặn: ' . blocked(fn() => $event->setPrice(-5)), $event->price() === 100000);
check('setCapacity(0) bị chặn: ' . blocked(fn() => $event->setCapacity(0)), $event->capacity() === 60);
check('setCapacity(1) khi đã có 2 người bị chặn: ' . blocked(fn() => $event->setCapacity(1)), $event->capacity() === 60);
$event->setCapacity(2);
check('setCapacity(2) hợp lệ → hết chỗ', $event->isFull());
check('hasStarted() đúng tại đúng giờ bắt đầu', $event->hasStarted($event->startAt()));

try {
    $event->capacity = 0;                          // property private
    check('Gán thẳng $event->capacity = 0 phải bị PHP chặn', false);
} catch (Error $ex) {
    check('Gán thẳng $event->capacity = 0: ' . $ex->getMessage(), true);
}

[$bad, $errors] = Event::fromInput([
    'title' => 'A', 'description' => 'ngắn', 'category' => 'x', 'location' => '',
    'start_at' => $now->modify('-1 day')->format('Y-m-d\TH:i'), 'capacity' => '0', 'price' => '-5',
]);
check('fromInput sai cả 7 trường → object null, 7 lỗi', $bad === null && count($errors) === 7);
foreach ($errors as $field => $message) {
    echo "        - $field: $message\n";
}

echo $fail === 0 ? "\nTất cả PASS\n" : "\n$fail kiểm tra FAIL\n";
exit($fail === 0 ? 0 : 1);
