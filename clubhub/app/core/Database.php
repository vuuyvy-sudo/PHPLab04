<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
        // private: không ai được viết new Database()
    }

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $db  = config('db');
            $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";
            try {
                self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                // Cùng múi giờ với PHP (public/index.php): NOW() trong SQL khớp new DateTimeImmutable().
                self::$pdo->exec("SET time_zone = '+07:00'");
            } catch (PDOException $ex) {
                error_log('DB connection failed: ' . $ex->getMessage());   
                http_response_code(500);
                exit('Không kết nối được cơ sở dữ liệu. Vui lòng thử lại sau.'); 
            }
        }
        return self::$pdo;
    }
}



