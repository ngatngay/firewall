# Firewall for PHP

DQH Firewall Mod

## Yêu cầu

- PHP 8.1+

## Cài đặt

```bash
composer require ngatngay/firewall-php:dev-main
```

## Sử dụng

Thay các tên miền trong ví dụ bằng tên miền của bạn. Gọi `run()` trước khi gửi nội dung đến trình duyệt.

```php
<?php

use Nightmare\Firewall;

require __DIR__ . '/vendor/autoload.php';

session_start();

$firewall = new Firewall();
$firewall->set_domains(['example.com', 'www.example.com']);
$firewall->run();
```

**Khi nâng cấp từ phiên bản cũ**, thay mảng cấu hình truyền vào constructor bằng các lệnh `set_*()` và gọi `run()` sau khi cấu hình. Chỉ khởi tạo đối tượng sẽ không kích hoạt firewall.

## Cấu hình

Mỗi thuộc tính có một cặp `get_*()` và `set_*()`. Chỉ cần gọi setter cho các giá trị muốn thay đổi.

### `domains`

- Kiểu dữ liệu: `array`
- Mặc định: `[]`
- Danh sách tên miền được phép gửi POST xác nhận. Cần đặt danh sách này để xác nhận thành công.

### `second_layer`

- Kiểu dữ liệu: `bool`
- Mặc định: `true`
- Bật kiểm tra các request liên tiếp. Giới hạn theo phút vẫn áp dụng khi tắt.

### `wait_time`

- Kiểu dữ liệu: `int`
- Mặc định: `20`
- Thời gian chờ khi vượt ngưỡng request liên tiếp, tính bằng giây.

### `penalty_allow`

- Kiểu dữ liệu: `int`
- Mặc định: `5`
- Ngưỡng đếm request liên tiếp trước khi yêu cầu chờ.

### `request_to_block_in_min`

- Kiểu dữ liệu: `int`
- Mặc định: `200`
- Số request trong một phút khiến phiên bị khóa trong 24 giờ.

### `wait_allow`

- Kiểu dữ liệu: `int`
- Mặc định: `3000`
- Thời gian chờ trước khi gửi biểu mẫu xác nhận, tính bằng mili giây.

### `excludes`

- Kiểu dữ liệu: `array`
- Mặc định: danh sách bot có sẵn
- Các chuỗi User-Agent dùng để nhận diện bot được bỏ qua khi chưa có cookie kiểm tra.

## Ví dụ tùy chỉnh

Ví dụ thay đổi thời gian chờ và thêm một bot vào danh sách mặc định trước khi gọi `run()`.

```php
$firewall->set_wait_time(30);
$wait_time = $firewall->get_wait_time();

$excludes = $firewall->get_excludes();
$excludes[] = 'ExampleBot';
$firewall->set_excludes($excludes);
```

`set_excludes()` thay thế toàn bộ danh sách. Truyền `[]` để không loại trừ bot nào.
