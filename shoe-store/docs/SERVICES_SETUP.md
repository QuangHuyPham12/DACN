# Cấu hình AI VietQR và email

Cập nhật 22/10/2026. Website đã có mã kết nối, nhưng máy bàn giao chưa có khóa AI, ngân hàng nhận tiền hoặc SMTP. Hiện chatbot tra cứu danh mục theo quy tắc, khách thanh toán COD, email chỉ là bản xem thử. Không có giao dịch hoặc thư thật được gửi trong quá trình bàn giao.

## Chuẩn bị

Mở `.env` trong thư mục `shoe-store`. Chỉ chỉnh các dòng liên quan; giữ nguyên APP_KEY và DB_* để bảo toàn phiên, liên kết và database MySQL hiện tại. Không gửi file này qua chat hoặc đưa vào Git. Các giá trị dưới đây là chỗ điền, không phải tài khoản dùng được.

Sau mỗi lần lưu cấu hình, mở PowerShell tại `shoe-store`:

```powershell
& '..\.tools\php\php.exe' artisan config:clear
& '..\.tools\php\php.exe' artisan store:services-status
```

Khởi động lại tiến trình PHP nếu đang chạy. Dùng `start.ps1` để bật website cùng tác vụ nền; không mở thêm một web server nếu cổng 8000 đã được sử dụng. Khi đổi SMTP, dừng tác vụ nền bằng `stop-worker.ps1`, rồi chạy `start-worker.ps1` để nạp lại cấu hình. `store:services-status` chỉ kiểm tra cấu hình, không gọi API, gửi thư hoặc in bí mật.

## AI trả lời tự nhiên

Tạo khóa tại [OpenAI Platform](https://platform.openai.com/api-keys), dùng tài khoản có quyền API và hạn mức phù hợp. Khóa API chỉ đặt phía PHP:

```dotenv
OPENAI_API_KEY=
OPENAI_MODEL=gpt-4.1-mini
```

Điền khóa vào dòng trống, clear config và khởi động lại PHP. Kiểm tra bằng `php artisan store:ai-status`. Khi sẵn sàng thử một yêu cầu thật, chạy `php artisan store:ai-status --check`; lệnh này gọi OpenAI và có thể phát sinh phí theo tài khoản. Không cần gửi khóa cho người hỗ trợ.

Trên website, thử “Tôi đi học, muốn giày trắng dưới một triệu”, rồi hỏi tiếp “Đôi thứ hai chất liệu gì?”. AI dùng công cụ chỉ đọc để lấy giá, size, màu và tồn từ MySQL. Các mẫu có nhãn DEMO có thông số mô phỏng; chatbot phải nói rõ điều này. Khi API lỗi, giao diện báo đang chuyển về tra cứu danh mục. Xem thiết kế và các giới hạn ở [ADVISOR.md](ADVISOR.md).

## VietQR chuyển khoản

```dotenv
PAYMENT_BANK_BIN=
PAYMENT_BANK_NAME=
PAYMENT_ACCOUNT_NUMBER=
PAYMENT_ACCOUNT_NAME=
STORE_QR_HOLD_MINUTES=30
```

Điền BIN NAPAS gồm 6 chữ số của ngân hàng, tên ngân hàng, số tài khoản nhận tiền và tên chủ tài khoản không dấu. Lấy BIN từ nguồn chính thức của ngân hàng/VietQR, không dùng mã SWIFT. Lệnh kiểm tra chỉ xác nhận định dạng, không xác minh tài khoản thuộc về bạn.

Sau clear config, chọn chuyển khoản khi đặt đơn mới. Trước khi chuyển, dùng app ngân hàng quét QR và kiểm tra tên người nhận, số tài khoản, số tiền, nội dung. Thông tin ngân hàng được chụp lại ở thời điểm tạo đơn; đổi cấu hình không sửa QR trên đơn cũ. Nút “Đã chuyển khoản” chỉ gửi thông báo: nhân viên phải đối chiếu sao kê rồi xác nhận. Chưa tích hợp webhook ngân hàng. Không cần chuyển tiền thật khi bảo vệ đồ án. Xem [PAYMENT_DELIVERY.md](PAYMENT_DELIVERY.md).

## Email đơn hàng và khôi phục tài khoản

Lấy thông tin SMTP từ nhà cung cấp email; dùng mật khẩu ứng dụng nếu nhà cung cấp yêu cầu. Ví dụ cấu trúc cho SMTP cổng 587:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="SOLE Footwear"
```

Nhà cung cấp dùng TLS trực tiếp trên cổng 465 có thể yêu cầu `MAIL_SCHEME=smtps`; làm theo tài liệu SMTP của họ. Không tắt xác minh chứng chỉ để né lỗi. Dùng địa chỉ gửi đã được nhà cung cấp xác minh. Giá trị có khoảng trắng hoặc ký tự đặc biệt cần đặt trong dấu ngoặc kép theo cú pháp dotenv.

Sau lưu, clear config và khởi động lại worker. Thử quên mật khẩu bằng tài khoản/email thuộc quyền kiểm soát của bạn và kiểm tra hộp thư, spam, thời hạn liên kết. Thử đơn DEMO dùng email của bạn; trang quản trị email cho biết trạng thái gửi. Đơn hàng dùng outbox và tác vụ mỗi phút; có thể xử lý thủ công bằng `php artisan store:send-order-mail --limit=1` sau khi đã kiểm tra người nhận trong hàng đợi. Lệnh sẽ gửi email thật nếu SMTP đã bật. Các bản `preview` được tạo khi dùng log không được tự động gửi lại. SMTP nhận thư thành công không bảo đảm thư đã vào inbox.

Để quay về trình diễn offline, dùng `MAIL_MAILER=log`, để trống `OPENAI_API_KEY` và các trường PAYMENT_*, clear config, khởi động lại PHP/worker. Không xóa APP_KEY.

## Danh mục và hồ sơ bảo vệ

Đã sửa 24 mẫu theo 5 nhóm: Sneaker, chạy bộ, thể thao, casual và thời trang; có 6 hãng, 72 SKU, 48 ảnh minh họa và 6 ảnh stock tham khảo có ghi nguồn. Chất liệu, form, chăm sóc, size đều là dữ liệu demo có nhãn, chưa phải thông số hãng đã kiểm chứng. Size đang có SKU là 39 Trắng, 40 Đen, 41 Kem; các size khác chỉ là danh mục tham chiếu, chưa có hàng. Không tạo tồn kho để làm đẹp dữ liệu.

`php artisan store:catalog-sync` bổ sung dữ liệu demo gốc an toàn, tạo bản sao danh mục riêng trong storage/app/private/backups. Lệnh giữ nội dung tùy chỉnh, ảnh tải lên, giá, SKU, kho và chứng từ; chỉ sửa phân loại cũ lần đầu nhận diện mẫu demo. Cài mới/import SQL cần chạy lệnh này để khôi phục ảnh từ bộ tài nguyên đi kèm. Không chạy `migrate:fresh` hoặc reset seed trên database website.

Lợi nhuận theo giá vốn, trả từng sản phẩm, API hãng vận chuyển và nhiều kho được ghi ở hướng phát triển. Báo cáo và slide phân biệt chức năng đã kiểm thử với dịch vụ chưa kết nối thật.
