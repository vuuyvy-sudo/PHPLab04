# ClubHub — Sự kiện CLB sinh viên (PHPLab04 – Requirement)

Ứng dụng PHP thuần theo kiến trúc MVC: Router tự viết, entity có encapsulation, giá vé tính bằng đa hình
(interface `TicketPricing`), đăng ký sự kiện trong transaction. Không framework, không Composer.

Yêu cầu: PHP ≥ 8.1 (bật `pdo_mysql`, `mbstring`, `fileinfo`) và MySQL/MariaDB. XAMPP 8.1+ là đủ.

## Cài đặt
1. phpMyAdmin → tab SQL → chạy toàn bộ `database/schema.sql` (tạo database `clubhub` và dữ liệu mẫu).
2. Copy `config/config.example.php` thành `config/config.php`, sửa phần `db` cho đúng máy của bạn.

## Chạy
- **Terminal:** `cd clubhub` rồi `php -S localhost:8001 -t public` → http://localhost:8001
- **XAMPP:** copy thư mục `clubhub` vào `htdocs/` → http://localhost/clubhub/

## Tài khoản mẫu
| Username | Mật khẩu | Vai trò |
|---|---|---|
| admin | Admin@123 | admin |
| student | Student@123 | user |
| thanhbinh | ntb@gmail.com | user |

## Kiểm tra bằng terminal
```
php tests/event_entity_check.php
php tests/ticket_pricing_check.php
php tests/last_seat_check.php http://localhost/clubhub   (cần Apache đang chạy)
```

## Cấu trúc
```
public/            web root: index.php (front controller), assets/, uploads/
config/            routes.php (bảng route), config.example.php (config.php không đưa lên Git)
database/          schema.sql
app/core/          Router, Controller, Model, View, Database, Auth, Csrf, Flash, helpers
app/models/        Event, User (entity) + EventModel, RegistrationModel, UserModel (SQL)
app/services/      ImageUploader, tickets/ (TicketPricing + 3 loại vé + Tickets)
app/controllers/   Home, Event, Registration, Auth
app/views/         HTML
tests/             kiểm tra entity và giá vé trên terminal
sample-images/     ảnh thử upload (fake-image.jpg là file văn bản, phải bị từ chối)
```
