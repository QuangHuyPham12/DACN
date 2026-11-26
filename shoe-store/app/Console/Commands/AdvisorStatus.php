<?php

namespace App\Console\Commands;

use App\Services\ConversationalShoeAdvisor;
use Illuminate\Console\Command;
use Throwable;

class AdvisorStatus extends Command
{
    protected $signature = 'store:ai-status {--check : Gửi một câu hỏi thử tới OpenAI; có thể phát sinh phí API}';

    protected $description = 'Kiểm tra cấu hình chatbot, không hiển thị khóa hoặc dữ liệu khách hàng';

    public function handle(): int
    {
        if (! config('advisor.api_key')) {
            $this->warn('Chưa cấu hình OPENAI_API_KEY. Chat đang dùng tra cứu danh mục, chưa có AI hội thoại.');
            $this->line('Tự điền khóa trong .env, chạy php artisan config:clear rồi khởi động lại PHP.');

            return $this->option('check') ? self::FAILURE : self::SUCCESS;
        }
        $this->info('Đã có khóa trong cấu hình máy chủ (được ẩn).');
        $this->line('Model: '.config('advisor.model'));
        if (! $this->option('check')) {
            $this->line('Chưa kiểm tra kết nối. Dùng --check để gửi một câu hỏi thử có tính phí API theo tài khoản.');

            return self::SUCCESS;
        }
        try {
            app(ConversationalShoeAdvisor::class)->answer('Phí giao hàng hiện tại là bao nhiêu?');
            $this->info('Kết nối AI thành công, đã nhận câu trả lời. Hãy kiểm tra thêm hội thoại và tra sản phẩm trên website.');

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Chưa kết nối được AI. Kiểm tra khóa, quyền truy cập model, số dư/hạn mức API và kết nối HTTPS ra ngoài.');
            $this->line('Website vẫn dùng tư vấn danh mục. Nội dung lỗi nhà cung cấp và khóa không được hiển thị.');

            return self::FAILURE;
        }
    }
}
