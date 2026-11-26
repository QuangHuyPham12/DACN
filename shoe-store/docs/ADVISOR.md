# Chatbot hội thoại SOLE Assistant

## Đã hoàn thiện và trạng thái hiện tại

Chatbot đã được nâng cấp sang **AI hội thoại dùng OpenAI Responses API và công cụ tra cứu MySQL**. AI tự hiểu câu hỏi, đọc các lượt trò chuyện trước, quyết định có cần tra giày rồi viết câu trả lời. Không còn bước yêu cầu AI viết lại câu trả lời mẫu.

**Máy bàn giao chưa có API key nên website hiện vẫn hiện “Tư vấn theo danh mục · Chưa kết nối AI”.** Chế độ này dùng quy tắc có sẵn, không thể trả lời linh hoạt như mô hình AI. Muốn bật phần hội thoại vừa bổ sung, chủ website cần tự cấu hình khóa theo hướng dẫn dưới đây. Không cần sửa database hay cài mô hình trên máy.

SOLE Assistant có trên trang chủ, sản phẩm, thương hiệu, giỏ hàng và tài khoản. Khách không cần đăng nhập để hỏi.

## Bật AI trên máy của bạn

1. Tạo khóa API trong tài khoản OpenAI Platform có quyền sử dụng API/model và hạn mức thanh toán phù hợp. API tính phí theo lượng sử dụng; đặt ngân sách và theo dõi usage trong tài khoản. Không gửi khóa trong cuộc trò chuyện, ảnh chụp hoặc mã JavaScript.
2. Mở `.env` trong thư mục `shoe-store`, tự điền:

~~~dotenv
OPENAI_API_KEY=khóa-api-của-bạn
OPENAI_MODEL=gpt-4.1-mini
~~~

3. Từ thư mục `shoe-store`, chạy các lệnh sau bằng PowerShell. Lệnh đầu xóa cache cấu hình; lệnh thứ hai chỉ đọc cấu hình và **không gửi API**:

~~~powershell
..\.tools\php\php.exe artisan config:clear
..\.tools\php\php.exe artisan store:ai-status
~~~

4. Khởi động lại tiến trình PHP đang phục vụ website nếu cần. Để thử kết nối bằng một câu hỏi công khai, chạy lệnh sau. **Có gửi yêu cầu tới OpenAI và có thể phát sinh phí API**:

~~~powershell
..\.tools\php\php.exe artisan store:ai-status --check
~~~

Lệnh không hiện khóa hoặc nội dung lỗi nhà cung cấp. “Đã có khóa” chỉ xác nhận cấu hình; chỉ khi `--check` báo thành công mới xác nhận nhận được câu trả lời từ API. Model khác phải hỗ trợ Responses API, function calling và strict JSON Schema; cần kiểm thử lại khi đổi.

5. Tải lại website, mở SOLE Assistant và bấm “Bắt đầu lại”. Thử các câu dưới đây. Nhãn “AI · Có tra cứu danh mục” cho biết AI được cấu hình; nếu một câu bị lỗi, kết quả chuyển sang “AI tạm gián đoạn · Đang tra cứu danh mục”. Kiểm tra cả câu trả lời thực tế và lệnh `--check`, không chỉ nhìn nhãn.

Nếu chưa có API key, không cần điền khóa giả. Để tắt AI, xóa giá trị `OPENAI_API_KEY`, clear config rồi khởi động lại PHP.

## Câu hỏi để kiểm tra hội thoại

- “Mình đi cà phê với quần be, nên chọn màu giày nào cho dễ phối?” → tư vấn chung và hỏi thêm nếu cần, không ép chọn hãng/size trước.
- “Có đôi nào đi học, màu trắng, khoảng tám trăm nghìn không?” → AI chuyển nhu cầu thành điều kiện truy vấn.
- “Chỉ size 41 nhé” → đổi size, giữ các tiêu chí trước đó.
- “Không giới hạn giá nữa” / “Bất kỳ hãng nào” / “Bỏ hết tiêu chí” → bỏ đúng bộ lọc khách yêu cầu.
- “Có đôi nào rẻ hơn không?” → dựa vào giá vừa hiển thị; nếu chưa có căn cứ thì hỏi ngân sách.
- “So sánh hai đôi vừa tìm về giá, form và chất liệu” → đọc chi tiết hiện tại của các mẫu vừa hiển thị; chỗ chưa có dữ liệu cần nói rõ.
- Nút “Hỏi SOLE về đôi giày này” trên trang chi tiết → truyền mã sản phẩm đang xem cho AI tra thông tin.
- “Chân mình dài 25cm thì nên chọn thế nào?” → hướng dẫn đo và đối chiếu hãng/mẫu, không hứa chắc chắn vừa.
- “Giặt giày trắng thế nào?” → tư vấn chung; khuyến nghị riêng theo chất liệu chỉ khi đã biết chất liệu.
- “Phí ship, thanh toán QR và đổi size ra sao?” → dùng chính sách hiện có của website.

Câu chữ do mô hình sinh ra; các ví dụ là kịch bản đánh giá, không phải câu trả lời được cài sẵn. Chất lượng thực tế cần được kiểm tra với model và tài khoản API của chủ website.

## Cách AI tra dữ liệu

PHP gửi câu hỏi, tối đa 12 mục lịch sử (khoảng 6 cặp hỏi/đáp), bộ lọc hiện tại, mã sản phẩm đang xem, nhóm thẻ từng hiển thị và kiến thức công khai của cửa hàng. Giá cũ trên thẻ được gửi để hiểu “rẻ hơn”; giá/tồn hiện tại vẫn phải tra lại. Danh sách định danh tối đa 200 sản phẩm giúp nhận biết tên/ID; nếu danh sách bị cắt, AI vẫn có thể tìm theo tên. Mẫu đang xem được kiểm tra riêng, kể cả khi nằm ngoài 200 mục.

AI chỉ có hai công cụ:

| Công cụ | Dữ liệu được đọc |
| --- | --- |
| `search_catalog` | Lọc hãng, loại, size, màu, khoảng giá, tên hoặc tối đa 4 mã sản phẩm; trả tối đa 4 mẫu còn hàng. |
| `product_details` | Đọc mô tả, chất liệu, form, cách chăm sóc, ghi chú size và tối đa 25 SKU đang bán của mỗi mẫu; có cờ báo khi danh sách SKU bị cắt. |

PHP kiểm tra tên công cụ, các trường và giá trị tham số trước khi truy vấn. AI không được gửi SQL hoặc gọi URL tùy ý. Null trong bộ lọc nghĩa là giữ tiêu chí cũ; có trường riêng để xóa từng nhóm hoặc bắt đầu lại. Không tự nới bộ lọc khi hết kết quả. Tìm kiếm chỉ hiện sản phẩm đang bán, SKU đang bán, `stock - reserved_stock > 0`. Giá, size, màu và tồn trên thẻ thuộc **cùng một SKU**. Link và ảnh do PHP tạo; bấm thẻ sẽ chọn đúng SKU trên trang chi tiết.

Kết quả công cụ được gửi lại cho mô hình để nó trả lời theo câu hỏi. Thông số sản phẩm chưa có dữ liệu được trả về null. Chi tiết phục vụ so sánh có thể chứa các SKU khác size; thẻ mua vẫn giữ các tiêu chí khách đã chọn, không đổi sang size rẻ hơn. Kiến thức chăm sóc/phối đồ chung phải được phân biệt với thông tin đã xác nhận của một đôi cụ thể. Chat không giữ hàng; giỏ và bước đặt hàng kiểm tra lại tồn.

## Giới hạn, dữ liệu và lỗi

- Khóa chỉ nằm phía PHP; endpoint cố định `https://api.openai.com/v1/responses`, `store=false`. Không gửi dữ liệu từ bảng khách hàng, đơn hàng, nhân viên, sao kê, tài khoản ngân hàng hoặc file `.env` vào ngữ cảnh AI.
- Câu khách tự nhập và lịch sử chat sẽ được gửi OpenAI khi bật AI. Giao diện thông báo trước ô nhập; không nhập mật khẩu, thông tin cá nhân hoặc thanh toán. `store=false` không phải cam kết xóa dữ liệu ở mọi hệ thống của nhà cung cấp; xem chính sách tài khoản thực tế.
- Tối đa 3 yêu cầu API/lượt hỏi, 4 lời gọi công cụ tổng cộng, tối đa 1.000 output tokens mỗi yêu cầu; không chạy vòng lặp vô hạn hay tự retry. Tắt parallel tool calls. Giữ toàn bộ output items, kể cả reasoning, khi nối tiếp bằng function_call_output.
- Timeout mỗi yêu cầu tối đa 12 giây trong ngân sách mạng khoảng 24 giây; giao diện đợi tối đa 40 giây. API lỗi, hết hạn mức, timeout, trả thiếu, từ chối, công cụ lạ hoặc tham số sai đều chuyển về tư vấn danh mục và ghi nhãn rõ. Log chỉ ghi loại ngoại lệ, không ghi khóa, câu chat hoặc response body.
- Session giữ tối đa 12 mục lịch sử và tiêu chí. “Bắt đầu lại” xóa chat của phiên; đăng xuất cũng xóa. Không lưu lịch sử vào localStorage hay tạo thêm bảng. Session vẫn thuộc dữ liệu cần bảo vệ của cửa hàng.
- Giới hạn 1.000 ký tự/câu, 12 lượt POST/phút/IP; có CSRF và phản hồi private/no-store.
- Chat chỉ đọc thông tin công khai; không xem đơn riêng, tạo/hủy đơn, cập nhật tồn hoặc xác nhận thu/hoàn tiền. Khách xem đơn ở Tài khoản & đơn hàng hoặc liên kết riêng. Theo dõi vận chuyển hiện do nhân viên cập nhật, chưa phải GPS/API hãng giao hàng.
- Nội dung hiển thị bằng `textContent`; không thực thi HTML/link của mô hình. Thẻ sản phẩm chỉ cho URL cùng website.
- Mô hình vẫn có thể hiểu sai hoặc sinh câu trả lời sai. Dữ liệu/ảnh đồ án chưa xác nhận chính hãng, xuất xứ, chứng nhận hoặc bảo hành; chatbot được yêu cầu không tự cam kết. Nhân viên và bước thanh toán là nơi xác nhận giao dịch.

## Kiểm thử và xử lý lỗi

Các test trong `CustomerShoppingTest` và `AdvisorStatusTest` kiểm tra hội thoại trực tiếp, vòng gọi công cụ, nối tiếp reasoning/call_id, bộ lọc hỏi tiếp, tồn giữ chỗ, điều kiện cùng SKU, dữ liệu ẩn/riêng tư, lỗi kết nối/401, JSON hỏng, công cụ không hợp lệ, vòng lặp và ngân sách thời gian. HTTP được giả lập để kiểm tra tích hợp và ràng buộc máy chủ; **chưa gọi OpenAI bằng API key thật và chưa xác minh chất lượng diễn đạt của mô hình thật**.

Bộ kiểm thử xác minh ngày 20/11/2026: **111 tests, 1269 assertions đạt trên cả SQLite và MySQL 8.0.46**. Blade compile, JavaScript syntax và định dạng PHP đều đạt. Đã thử tra giày và tải lại lịch sử trên website thật trong chế độ danh mục; [ảnh kiểm tra giao diện](screenshots/advisor-conversation-ready.jpg) hiển thị đúng trạng thái chưa kết nối AI.

Nếu vẫn thấy “Chưa kết nối AI”: kiểm tra đã điền đúng `.env` của `shoe-store`, clear config, khởi động lại PHP và chạy `store:ai-status`. Nếu có khóa nhưng fallback: chạy `--check`, kiểm tra quyền model, hạn mức/số dư API và HTTPS ra ngoài. Không dán khóa hoặc toàn bộ `.env` lên chat khi cần hỗ trợ.

Tài liệu OpenAI Docs đã tham chiếu: [Function calling](https://developers.openai.com/api/docs/guides/function-calling?api-mode=responses) và [Structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs).

Cấu hình thanh toán và theo dõi đơn: [PAYMENT_DELIVERY.md](PAYMENT_DELIVERY.md).
