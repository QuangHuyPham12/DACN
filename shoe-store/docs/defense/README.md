# Hồ sơ bảo vệ SOLE

Đề tài: **Xây dựng website quản lý cửa hàng bán giày bằng PHP, JavaScript và MySQL**. Cập nhật 22/10/2026. Nhóm 6: Phạm Quang Huy (20234066) và Đào Ngọc Tú (20233626), theo thông tin trong tệp kế hoạch Word có sẵn của nhóm.

## Tệp dùng để trình bày

| Tệp | Nội dung |
|---|---|
| [Báo cáo Word V3](BAO_CAO_KY_THUAT_SOLE_V3.docx) | 15 trang, chỉnh sửa được |
| [Báo cáo PDF V3](BAO_CAO_KY_THUAT_SOLE_V3.pdf) | Xuất từ Word, kiểm tra từng trang |
| [Slide bảo vệ V3](SLIDE_BAO_VE_SOLE_V3.pptx) | 14 slide, chữ và thẻ chỉnh sửa được, có ghi chú nguồn |
| [Nguồn nội dung báo cáo V3](BAO_CAO_KY_THUAT_SOLE_V3.md) | Đối chiếu nội dung và sơ đồ |
| [Hướng dẫn bật dịch vụ](../SERVICES_SETUP.md) | Tự điền AI, ngân hàng, SMTP và kiểm tra |
| [Kịch bản demo](../DEMO.md) | Thao tác trình bày và câu hỏi thường gặp |
| [Kiểm thử](../TESTING.md) | 111 ca / 1269 assertions trên SQLite và MySQL |

Sử dụng **V3** khi bảo vệ. Báo cáo và slide trước đó được giữ làm lịch sử; không dùng số liệu kiểm thử ở bản cũ. Tài liệu gốc trong BaoCaoBTL/Word giữ nguyên để đối chiếu mẫu. Hai bản kế hoạch Markdown đã được ghi chú tình trạng triển khai mới. Đối chiếu yêu cầu hình thức, thời hạn và thông tin giảng viên trước khi nộp; hồ sơ không tự tạo điểm, nhận xét hay xác nhận của giảng viên. Chưa tạo video quay thao tác.

## Nội dung đã đồng bộ

MySQL sole_store cổng 3309 có 34 bảng, 24 mẫu, 72 SKU, 6 hãng, 5 loại và 48 ảnh vẽ minh họa. Có 5 phiếu nhập, 34 đơn và 30 thanh toán. Phân loại theo từng mẫu đã thay cách gán theo vị trí. Mỗi mẫu có mô tả riêng và thông số mô phỏng; nhãn DEMO xuất hiện ở website và dữ liệu AI. Ảnh không phải ảnh chính xác của hãng hoặc màu SKU. SKU hiện có size 39 Trắng, 40 Đen, 41 Kem; không thêm hàng cho size tham chiếu.

Đã có AI hội thoại với công cụ tra MySQL chỉ đọc, VietQR cần đối soát, email outbox, hết hạn QR, khôi phục tài khoản, đánh giá đã mua và yêu cầu đổi/trả. **Máy hiện chưa có khóa AI, ngân hàng nhận tiền hoặc SMTP**: chat đang dùng quy tắc, khách dùng COD và email preview. HTTP fake kiểm thử tích hợp AI; chưa gọi mô hình thật, chuyển tiền hay gửi SMTP thật. store:services-status phân biệt cấu hình với kết nối đã được xác minh.

Vị trí giao hàng do nhân viên cập nhật. Lợi nhuận theo giá vốn, trả từng sản phẩm, API vận chuyển, webhook ngân hàng và nhiều kho nằm ở hướng phát triển.

## Chạy và kiểm tra

Chạy start.ps1 từ shoe-store để bật website và scheduler. Trang khách ở [127.0.0.1:8000](http://127.0.0.1:8000), quản trị ở [/admin](http://127.0.0.1:8000/admin). Database kiểm thử sole_store_test được tách riêng.

Sau cài mới hoặc import SQL, dùng `php artisan store:catalog-sync` để phục hồi ảnh đi kèm. Lệnh sao lưu danh mục riêng, không reset database, không sửa giá/kho/chứng từ và giữ nội dung tùy chỉnh/ảnh tải lên. Hai bản SQL đã thử import trên MySQL 8.0.46; đối chiếu kho–đơn–tiền có errors rỗng.

## Nguồn và kiểm tra tài liệu

scripts/build_defense_report.py tạo Word, Markdown và sơ đồ bằng python-docx/Pillow. Word V3 được xuất PDF bằng Microsoft Word, raster hóa bằng PDFium và kiểm tra từng trang; LibreOffice không có trên máy. scripts/build_defense_slides.mjs tạo slide bằng runtime @oai/artifact-tool. Các kiểm tra cấu trúc, hình học, phông Arial và nhập lại 14 slide đều đạt, đồng thời từng slide đã được xem ảnh.

validation-slides-v3.json ghi kết quả kỹ thuật; không khẳng định đã trình chiếu trên mọi phiên bản PowerPoint. Khi tạo phiên bản tiếp theo, đổi tên output/receipt trong script để giữ bản đã kiểm tra. Ảnh chụp phần mới ở docs/screenshots/catalog-completed-desktop.png và catalog-completed-mobile.png; các ảnh luồng cũ được giữ từ lần kiểm tra trước. Website không cần thư viện tạo báo cáo/slide để chạy.
