# Triển khai production (không dùng cấu hình local)

Các tệp `.env.example`, `.env.mysql.example` và `.env.sqlite.example` dành cho phát triển. Không sao chép nguyên trạng lên máy chủ và không đưa `.env` vào Git.

1. Cài PHP 8.2+, Composer và MySQL; cấu hình web server trỏ document root tới `shoe-store/public`, bật HTTPS.
2. Tạo `.env` riêng trên máy chủ từ `.env.example`, điền thông tin thật: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://ten-mien-cua-ban`, mật khẩu database riêng, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, thông tin SMTP và ngân hàng thực nếu bật thanh toán QR. Không sử dụng mật khẩu hoặc tài khoản demo.
3. Tạo `APP_KEY` riêng bằng `php artisan key:generate` (không thay key sau khi có dữ liệu/phiên hoạt động). Cấp quyền ghi cho `storage` và `bootstrap/cache`.
4. Chạy `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`. Không chạy seeder demo trên production.
5. Cấu hình queue worker và scheduler theo [SERVICES_SETUP.md](SERVICES_SETUP.md); kiểm tra email và quy trình thanh toán bằng dữ liệu thật trước khi nhận đơn.
6. Kiểm tra lại `APP_DEBUG=false` và `APP_ENV=production` trên máy chủ; sao lưu database và kiểm soát quyền truy cập trước khi mở công khai. Không dùng `artisan serve` làm web server production.

Trên máy phát triển Windows của dự án, thay `php` trong các lệnh kiểm thử bằng `..\.tools\php\php.exe` khi đang đứng trong `shoe-store`. Không đổi `.env` local chỉ để chuẩn bị triển khai.
