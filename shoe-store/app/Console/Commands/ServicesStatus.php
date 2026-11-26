<?php

namespace App\Console\Commands;

use App\Services\BankTransfer;
use Illuminate\Console\Command;

class ServicesStatus extends Command
{
    protected $signature = 'store:services-status';

    protected $description = 'Kiểm tra độ sẵn sàng AI, VietQR, SMTP; không gửi yêu cầu hoặc in bí mật';

    public function handle(BankTransfer $bank): int
    {
        $ai = filled(config('advisor.api_key'));
        $qr = $bank->snapshot() !== null;
        $smtp = config('mail.default') === 'smtp'
            && filled(config('mail.mailers.smtp.host'))
            && ! in_array(config('mail.mailers.smtp.host'), ['127.0.0.1', 'localhost'])
            && filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password'))
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)
            && ! str_ends_with((string) config('mail.from.address'), '@example.com');
        $this->table(['Dịch vụ', 'Cấu hình trên máy'], [
            ['AI hội thoại', $ai ? 'Có khóa; chưa xác minh kết nối' : 'Chưa có khóa; đang tra cứu danh mục'],
            ['VietQR', $qr ? 'Đủ trường hợp lệ; cần đối chiếu người nhận bằng app ngân hàng' : 'Chưa đủ thông tin; khách dùng COD'],
            ['Email SMTP', $smtp ? 'Đủ trường cơ bản; chưa xác minh gửi thư' : 'Chưa đủ SMTP; kiểm tra MAIL_* theo hướng dẫn'],
        ]);
        $this->line('Không gọi API, không gửi email, không phát sinh thanh toán. Xem docs/SERVICES_SETUP.md.');

        return self::SUCCESS;
    }
}
