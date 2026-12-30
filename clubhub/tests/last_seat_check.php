<?php
declare(strict_types=1);
// Thử tình huống "chỗ cuối cùng": 6 người gửi đăng ký ĐỒNG THỜI vào sự kiện chỉ còn 1 chỗ.
// Cần web server đang chạy và xử lý được nhiều request cùng lúc (Apache của XAMPP):
//   php tests/last_seat_check.php http://localhost/clubhub
// Script tự tạo 6 tài khoản race0..race5, sau khi thử thì xoá và trả sự kiện #5 về như cũ.

if (!extension_loaded('curl')) {
    exit("Cần bật extension=curl trong php.ini\n");
}
$base = rtrim($argv[1] ?? 'http://localhost/clubhub', '/');
$db = (require __DIR__ . '/../config/config.php')['db'];
$pdo = new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'],
               [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

const EVENT_ID = 5;
const PEOPLE   = 6;

function cleanup(PDO $pdo): void
{
    $pdo->exec("DELETE r FROM registrations r JOIN users u ON u.id = r.user_id WHERE u.username REGEXP '^race[0-9]$'");
    $pdo->exec("DELETE FROM users WHERE username REGEXP '^race[0-9]$'");
}

function client(string $url, string $jar, ?array $post = null): CurlHandle
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_PROXY => '']);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    return $ch;
}

function token(string $base, string $jar): string
{
    $ch = client("$base/login", $jar);
    $html = (string)curl_exec($ch);
    unset($ch);                                        // đóng handle để cookie được ghi ra file
    if (!preg_match('/csrf_token" value="(\w+)"/', $html, $m)) {
        exit("Không mở được $base/login\n");
    }
    return $m[1];
}

cleanup($pdo);
$count  = (int)$pdo->query('SELECT COUNT(*) FROM registrations WHERE event_id = ' . EVENT_ID)->fetchColumn();
$oldCap = (int)$pdo->query('SELECT capacity FROM events WHERE id = ' . EVENT_ID)->fetchColumn();
$pdo->exec('UPDATE events SET capacity = ' . ($count + 1) . ' WHERE id = ' . EVENT_ID);

$insert = $pdo->prepare("INSERT INTO users (username, email, full_name, password_hash, role) VALUES (?, ?, ?, ?, 'user')");
$multi = curl_multi_init();
$jars = $handles = [];
for ($i = 0; $i < PEOPLE; $i++) {
    $insert->execute(["race$i", "race$i@example.com", "Race $i", password_hash('race@12345', PASSWORD_DEFAULT)]);
    $jars[$i] = tempnam(sys_get_temp_dir(), 'race');
    $ch = client("$base/login", $jars[$i], ['csrf_token' => token($base, $jars[$i]), 'username' => "race$i", 'password' => 'race@12345']);
    curl_exec($ch);
    unset($ch);
    $handles[$i] = client("$base/events/" . EVENT_ID . '/register', $jars[$i], ['csrf_token' => token($base, $jars[$i]), 'ticket' => 'standard']);
    curl_multi_add_handle($multi, $handles[$i]);
}
do {                                                   // gửi 6 request cùng lúc
    curl_multi_exec($multi, $running);
    curl_multi_select($multi);
} while ($running > 0);

$after = (int)$pdo->query('SELECT COUNT(*) FROM registrations WHERE event_id = ' . EVENT_ID)->fetchColumn();
echo "Sức chứa: " . ($count + 1) . " | đã có: $count | " . PEOPLE . " request đồng thời\n";
echo "Sau khi thử: $after người đăng ký → " . ($after === $count + 1 ? 'PASS (không vượt sức chứa)' : 'FAIL (sai số chỗ)') . "\n";

cleanup($pdo);
$pdo->exec("UPDATE events SET capacity = $oldCap WHERE id = " . EVENT_ID);
array_map('unlink', $jars);
