$ErrorActionPreference = 'Stop'

$reportRoot = Split-Path -Parent $PSScriptRoot
$reference = Join-Path $reportRoot 'templates\MAU BAO CAO DA.docx'
$output = Join-Path $reportRoot 'deliverables\BAO CAO DO AN TOT NGHIEP DACN.docx'
$tempRoot = Join-Path $env:TEMP 'dacn-report-build'
New-Item -ItemType Directory -Force -Path $tempRoot | Out-Null

# Template distillation record. The retained reference remains unchanged.
@"
Reference: $reference
Purpose: New graduation report derived from the retained report template.
Editable content: word/document.xml body only.
Preserve: styles, numbering, theme, headers, footers, media, relationships, and section properties.
Output: $output
"@ | Set-Content -LiteralPath (Join-Path $tempRoot 'artifact.md') -Encoding utf8

Add-Type -AssemblyName System.IO.Compression.FileSystem

function Escape-Xml([string]$Text) {
    if ($null -eq $Text) { return '' }
    return [System.Security.SecurityElement]::Escape($Text)
}

function P([string]$Text, [string]$Style = 'Normal', [string]$Align = 'both', [bool]$Bold = $false, [bool]$PageBreak = $false, [bool]$Italic = $false) {
    $ppr = ''
    if ($Style) { $ppr += '<w:pStyle w:val="' + $Style + '"/>' }
    if ($Align -and $Align -ne 'both') { $ppr += '<w:jc w:val="' + $Align + '"/>' }
    if ($PageBreak) { $ppr += '<w:pageBreakBefore/>' }
    $rpr = ''
    if ($Bold) { $rpr += '<w:b/>' }
    if ($Italic) { $rpr += '<w:i/>' }
    return '<w:p><w:pPr>' + $ppr + '</w:pPr><w:r><w:rPr>' + $rpr + '</w:rPr><w:t xml:space="preserve">' + (Escape-Xml $Text) + '</w:t></w:r></w:p>'
}

function Blank([int]$Count = 1) {
    $out = ''
    for ($i = 0; $i -lt $Count; $i++) { $out += '<w:p><w:r><w:t xml:space="preserve"></w:t></w:r></w:p>' }
    return $out
}

function Cell([string]$Text, [bool]$Header = $false, [string]$Width = '0') {
    $shade = if ($Header) { '<w:shd w:val="clear" w:fill="1F4E78"/>' } else { '' }
    $color = if ($Header) { '<w:color w:val="FFFFFF"/>' } else { '' }
    $bold = if ($Header) { '<w:b/>' } else { '' }
    $width = if ($Width -ne '0') { '<w:tcW w:w="' + $Width + '" w:type="dxa"/>' } else { '' }
    return '<w:tc><w:tcPr>' + $width + $shade + '<w:tcMar><w:top w:w="80" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tcMar></w:tcPr><w:p><w:pPr><w:jc w:val="left"/></w:pPr><w:r><w:rPr>' + $bold + $color + '</w:rPr><w:t xml:space="preserve">' + (Escape-Xml $Text) + '</w:t></w:r></w:p></w:tc>'
}

function Table([object[]]$Rows, [int[]]$Widths) {
    $grid = ''
    foreach ($width in $Widths) { $grid += '<w:gridCol w:w="' + $width + '"/>' }
    $out = '<w:tbl><w:tblPr><w:tblStyle w:val="TableGrid"/><w:tblW w:w="0" w:type="auto"/><w:tblLayout w:type="autofit"/><w:tblBorders><w:top w:val="single" w:sz="4" w:color="D9D9D9"/><w:left w:val="single" w:sz="4" w:color="D9D9D9"/><w:bottom w:val="single" w:sz="4" w:color="D9D9D9"/><w:right w:val="single" w:sz="4" w:color="D9D9D9"/><w:insideH w:val="single" w:sz="4" w:color="D9D9D9"/><w:insideV w:val="single" w:sz="4" w:color="D9D9D9"/></w:tblBorders></w:tblPr><w:tblGrid>' + $grid + '</w:tblGrid>'
    for ($r = 0; $r -lt $Rows.Count; $r++) {
        $isHeader = $r -eq 0
        $head = if ($isHeader) { '<w:trPr><w:tblHeader/></w:trPr>' } else { '' }
        $out += '<w:tr>' + $head
        for ($c = 0; $c -lt $Rows[$r].Count; $c++) {
            $out += Cell ([string]$Rows[$r][$c]) $isHeader ([string]$Widths[$c])
        }
        $out += '</w:tr>'
    }
    return $out + '</w:tbl>'
}

function Bullet([string]$Text) {
    return P ('- ' + $Text) 'Normal' 'both' $false $false $false
}

if (Test-Path -LiteralPath $output) { Remove-Item -LiteralPath $output -Force }
Copy-Item -LiteralPath $reference -Destination $output

$refZip = [System.IO.Compression.ZipFile]::OpenRead($reference)
try {
    $entry = $refZip.GetEntry('word/document.xml')
    $reader = [System.IO.StreamReader]::new($entry.Open())
    [xml]$sourceXml = $reader.ReadToEnd()
    $reader.Dispose()
    $ns = [System.Xml.XmlNamespaceManager]::new($sourceXml.NameTable)
    $ns.AddNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main')
    $sectPr = $sourceXml.SelectSingleNode('/w:document/w:body/w:sectPr', $ns).OuterXml
} finally {
    $refZip.Dispose()
}

$body = [System.Collections.Generic.List[string]]::new()

# Cover
$body.Add((Blank 5))
$body.Add((P 'BÁO CÁO ĐỒ ÁN TỐT NGHIỆP' 'Heading1' 'center' $true $false $false))
$body.Add((Blank 2))
$body.Add((P 'XÂY DỰNG WEBSITE QUẢN LÝ VÀ BÁN HÀNG CỬA HÀNG GIÀY' 'Heading1' 'center' $true $false $false))
$body.Add((Blank 7))
$body.Add((P 'Sinh viên thực hiện: [Họ và tên]' 'Normal' 'center'))
$body.Add((P 'Mã số sinh viên: [MSSV]' 'Normal' 'center'))
$body.Add((P 'Lớp: [Lớp]' 'Normal' 'center'))
$body.Add((P 'Giảng viên hướng dẫn: [Họ và tên giảng viên]' 'Normal' 'center'))
$body.Add((Blank 5))
$body.Add((P 'Năm 2026' 'Normal' 'center' $false $false $false))

$body.Add((P 'LỜI CẢM ƠN' 'Heading1' 'center' $true $true))
$body.Add((P 'Trong quá trình thực hiện đồ án Xây dựng Website Quản lý và Bán hàng Cửa hàng Giày, em đã nhận được sự hướng dẫn, góp ý và hỗ trợ từ giảng viên hướng dẫn, quý thầy cô và bạn bè.'))
$body.Add((P 'Em xin chân thành cảm ơn giảng viên hướng dẫn đã định hướng đề tài, góp ý về phân tích nghiệp vụ, thiết kế cơ sở dữ liệu và triển khai hệ thống. Em cũng xin cảm ơn quý thầy cô đã trang bị kiến thức nền tảng về lập trình web, cơ sở dữ liệu, kiểm thử phần mềm và quản lý dự án.'))
$body.Add((P 'Mặc dù đã cố gắng hoàn thiện sản phẩm, báo cáo vẫn có thể còn những thiếu sót. Em mong nhận được các ý kiến đóng góp để tiếp tục hoàn thiện hệ thống trong tương lai.'))

$body.Add((P 'DANH MỤC TỪ VIẾT TẮT' 'Heading1' 'center' $true $true))
$body.Add((Table @(
    @('Từ viết tắt', 'Ý nghĩa'),
    @('CSDL', 'Cơ sở dữ liệu'),
    @('MVC', 'Model - View - Controller'),
    @('SKU', 'Mã định danh biến thể hàng hóa'),
    @('POS', 'Bán hàng tại quầy'),
    @('ERD', 'Sơ đồ thực thể liên kết'),
    @('QR', 'Mã phản hồi nhanh dùng trong thanh toán'),
    @('CRUD', 'Tạo, đọc, cập nhật và xóa dữ liệu')
) @(1800, 7200)))

$body.Add((P 'MỞ ĐẦU' 'Heading1' 'center' $true $true))
$body.Add((P '1. Lý do chọn đề tài' 'Heading2'))
$body.Add((P 'Trong bối cảnh thương mại điện tử và hoạt động bán lẻ phát triển mạnh, các cửa hàng giày không chỉ cần quản lý hàng hóa tại quầy mà còn cần cung cấp trải nghiệm mua sắm trực tuyến. Việc quản lý bằng sổ sách hoặc bảng tính rời rạc dễ dẫn đến sai lệch tồn kho, khó kiểm soát trạng thái đơn hàng và tốn thời gian khi tổng hợp báo cáo.'))
$body.Add((P 'Đặc thù của ngành hàng giày là một mẫu sản phẩm có thể tồn tại dưới nhiều biến thể về kích cỡ, màu sắc và giá bán. Vì vậy, hệ thống cần quản lý tồn kho theo từng biến thể SKU thay vì chỉ quản lý số lượng chung theo tên sản phẩm.'))
$body.Add((P '2. Mục tiêu đề tài' 'Heading2'))
foreach ($item in @('Xây dựng website quản lý và bán hàng cho cửa hàng giày.', 'Quản lý sản phẩm theo biến thể size, màu sắc và SKU.', 'Hỗ trợ nhập hàng, bán hàng tại quầy, bán hàng online và kiểm soát tồn kho.', 'Hỗ trợ giỏ hàng, mã giảm giá, COD, chuyển khoản QR, giao vận và đổi trả.', 'Phân quyền quản trị viên, nhân viên và khách hàng.', 'Cung cấp dashboard, báo cáo doanh thu và cảnh báo tồn kho thấp.')) { $body.Add((Bullet $item)) }
$body.Add((P '3. Phạm vi nghiên cứu' 'Heading2'))
$body.Add((P 'Đề tài được triển khai cho một cửa hàng giày có một kho hàng. Hệ thống phục vụ khách vãng lai, khách hàng có tài khoản, nhân viên và quản trị viên. Các nghiệp vụ chính gồm quản lý sản phẩm, biến thể, tồn kho, nhập hàng, bán hàng tại quầy, đặt hàng trực tuyến, thanh toán, vận chuyển, đổi trả và báo cáo.'))
$body.Add((P 'Đề tài chưa tích hợp đối soát ngân hàng tự động, API vận chuyển thực tế, đa chi nhánh, đa kho, quét mã vạch và kế toán chuyên sâu.'))
$body.Add((P '4. Phương pháp nghiên cứu' 'Heading2'))
$body.Add((P 'Đề tài được thực hiện bằng phương pháp khảo sát nghiệp vụ bán lẻ, phân tích yêu cầu, thiết kế cơ sở dữ liệu quan hệ, áp dụng kiến trúc MVC, xây dựng chức năng theo phân hệ và kiểm thử theo các luồng nghiệp vụ chính.'))

$body.Add((P 'CHƯƠNG 1. CƠ SỞ LÝ THUYẾT VÀ CÔNG NGHỆ' 'Heading1' 'center' $true $true))
$body.Add((P '1.1. Tổng quan bài toán' 'Heading2'))
$body.Add((P 'Website quản lý và bán hàng cửa hàng giày được xây dựng để quản lý đồng thời nghiệp vụ nội bộ và trải nghiệm mua sắm trực tuyến. Về phía nội bộ, hệ thống quản lý sản phẩm, biến thể, nhà cung cấp, khách hàng, phiếu nhập, đơn bán, tồn kho và báo cáo. Về phía khách hàng, hệ thống hỗ trợ xem sản phẩm, giỏ hàng, đặt hàng, theo dõi đơn và gửi yêu cầu hỗ trợ.'))
$body.Add((P '1.2. Kiến trúc MVC' 'Heading2'))
$body.Add((P 'Hệ thống sử dụng mô hình MVC. Model biểu diễn dữ liệu và các quan hệ. View hiển thị giao diện. Controller tiếp nhận request, xác thực, phân quyền và điều phối xử lý. Service tập trung các nghiệp vụ phức tạp như tạo đơn, xác nhận nhập hàng, giữ hàng, hoàn tiền và điều chỉnh tồn kho.'))
$body.Add((P '1.3. Công nghệ sử dụng' 'Heading2'))
$body.Add((Table @(
    @('Thành phần', 'Công nghệ', 'Vai trò'),
    @('Ngôn ngữ', 'PHP 8.2', 'Xử lý nghiệp vụ phía máy chủ'),
    @('Framework', 'Laravel 12', 'Routing, ORM, migration, validation, queue và mail'),
    @('Frontend', 'Blade, Vite, Tailwind CSS', 'Xây dựng và đóng gói giao diện'),
    @('CSDL', 'SQLite mặc định; hỗ trợ MySQL, MariaDB, PostgreSQL, SQL Server', 'Lưu trữ dữ liệu quan hệ'),
    @('Kiểm thử', 'PHPUnit', 'Kiểm thử feature và unit'),
    @('Thanh toán', 'VietQR/NAPAS payload', 'Tạo thông tin chuyển khoản QR')
) @(1800, 2600, 4600)))
$body.Add((P '1.4. Bảo mật và tính nhất quán dữ liệu' 'Heading2'))
$body.Add((P 'Hệ thống kiểm tra dữ liệu tại server, giới hạn số lần đăng nhập sai, dùng middleware phân quyền và bảo vệ session. Các nghiệp vụ ảnh hưởng tồn kho, thanh toán, hoàn tiền và giữ hàng được xử lý trong transaction. Dữ liệu đơn hàng sử dụng token theo dõi và checkout token nhằm hạn chế tạo trùng đơn.'))
$body.Add((P 'Kết luận chương 1' 'Heading2'))
$body.Add((P 'Chương 1 đã trình bày bài toán, kiến trúc MVC, công nghệ sử dụng và các biện pháp bảo mật. Đây là nền tảng cho việc phân tích nghiệp vụ và thiết kế hệ thống.'))

$body.Add((P 'CHƯƠNG 2. PHÂN TÍCH YÊU CẦU HỆ THỐNG' 'Heading1' 'center' $true $true))
$body.Add((P '2.1. Các tác nhân' 'Heading2'))
$body.Add((Table @(
    @('Tác nhân', 'Vai trò'),
    @('Khách vãng lai', 'Xem catalog, lọc sản phẩm, thêm giỏ hàng và đặt hàng online'),
    @('Khách hàng', 'Quản lý hồ sơ, yêu thích, theo dõi đơn, đánh giá và gửi yêu cầu hỗ trợ'),
    @('Nhân viên', 'Bán tại quầy, quản lý đơn hàng, khách hàng, tồn kho và xử lý yêu cầu hỗ trợ'),
    @('Quản trị viên', 'Quản lý toàn bộ dữ liệu, sản phẩm, nhân viên, kho, coupon, đổi trả và báo cáo'),
    @('Tác vụ nền', 'Gửi email xác nhận đơn hàng và theo dõi trạng thái gửi email')
) @(2200, 6800)))
$body.Add((P '2.2. Yêu cầu chức năng' 'Heading2'))
$body.Add((P '2.2.1. Phân hệ khách hàng và catalog' 'Heading3'))
foreach ($item in @('Xem danh sách sản phẩm, thương hiệu, chi tiết sản phẩm và đánh giá đã duyệt.', 'Tìm kiếm và lọc theo danh mục, thương hiệu, size, màu sắc, khoảng giá và trạng thái còn hàng.', 'Quản lý giỏ hàng, áp dụng mã giảm giá và tạo đơn online.', 'Theo dõi đơn bằng token; gửi thông báo đã chuyển khoản hoặc hủy đơn khi đủ điều kiện.', 'Đăng ký, đăng nhập, đổi mật khẩu, yêu thích sản phẩm, đánh giá và gửi yêu cầu đổi/trả.')) { $body.Add((Bullet $item)) }
$body.Add((P '2.2.2. Phân hệ quản trị' 'Heading3'))
foreach ($item in @('Quản lý danh mục, thương hiệu, size, màu, khách hàng và nhà cung cấp.', 'Quản lý sản phẩm, thư viện ảnh, trạng thái bán và biến thể SKU.', 'Lập và xác nhận phiếu nhập hàng.', 'Lập đơn bán tại quầy, xác nhận thanh toán, hủy đơn và theo dõi đơn online.', 'Theo dõi tồn kho, lịch sử kho, điều chỉnh tồn và trả hàng.', 'Quản lý coupon, đánh giá, yêu cầu hỗ trợ, email đơn hàng, báo cáo và xuất CSV.')) { $body.Add((Bullet $item)) }
$body.Add((P '2.3. Yêu cầu phi chức năng' 'Heading2'))
foreach ($item in @('Giao diện rõ ràng, dễ thao tác và thích ứng với các kích thước màn hình phổ biến.', 'Dữ liệu đầu vào được kiểm tra trước khi lưu.', 'Không cho phép bán vượt tồn có thể bán.', 'Bảo toàn lịch sử giao dịch và hạn chế xóa dữ liệu đã phát sinh quan hệ.', 'Các chức năng quản trị yêu cầu đúng quyền truy cập.', 'Các giao dịch quan trọng phải nhất quán khi xảy ra lỗi hoặc thao tác đồng thời.')) { $body.Add((Bullet $item)) }
$body.Add((P '2.4. Quy trình nghiệp vụ chính' 'Heading2'))
$body.Add((P 'Quy trình nhập hàng: quản trị viên lập phiếu nháp, chọn nhà cung cấp và biến thể, nhập số lượng cùng đơn giá. Khi xác nhận, hệ thống tăng tồn kho theo từng biến thể, ghi lịch sử kho và chuyển phiếu sang trạng thái confirmed.'))
$body.Add((P 'Quy trình bán tại quầy: nhân viên tạo đơn nháp, chọn khách hàng và biến thể, nhập số lượng, chọn phương thức thanh toán. Khi hoàn tất, hệ thống kiểm tra tồn lần cuối, trừ kho, tạo thanh toán, ghi lịch sử kho và chuyển đơn sang completed.'))
$body.Add((P 'Quy trình bán online: khách thêm hàng vào giỏ, áp coupon, nhập thông tin giao nhận và chọn COD hoặc QR. Đơn QR giữ hàng bằng reserved_stock. Nhân viên đối soát tiền, cập nhật giao vận, sau đó hoàn tất đơn khi giao thành công.'))
$body.Add((P 'Kết luận chương 2' 'Heading2'))
$body.Add((P 'Chương 2 đã xác định tác nhân, yêu cầu chức năng, yêu cầu phi chức năng và các luồng nghiệp vụ quan trọng. Đây là cơ sở để thiết kế dữ liệu và cài đặt hệ thống.'))

$body.Add((P 'CHƯƠNG 3. THIẾT KẾ HỆ THỐNG' 'Heading1' 'center' $true $true))
$body.Add((P '3.1. Kiến trúc tổng thể' 'Heading2'))
$body.Add((P 'Người dùng truy cập giao diện Blade trên trình duyệt. Request được định tuyến bởi Laravel routes, kiểm tra qua middleware xác thực và phân quyền, sau đó được controller điều phối. Các nghiệp vụ giao dịch sử dụng service, model Eloquent và cơ sở dữ liệu quan hệ. Các email đơn hàng được xử lý qua hàng đợi.'))
$body.Add((P '3.2. Sơ đồ quan hệ dữ liệu' 'Heading2'))
$body.Add((P 'categories 1-N products N-1 brands; products 1-N product_images và 1-N product_variants; sizes và colors liên kết 1-N với product_variants. suppliers 1-N purchase_orders; purchase_orders 1-N purchase_order_items. customers 1-0..1 customer_accounts và 1-N sales_orders. sales_orders 1-N sales_order_items, 1-0..1 payments, 1-N order_events, 1-N order_messages và 1-0..1 sales_returns. customer_accounts và products có quan hệ N-N thông qua wishlists.'))
$body.Add((P '3.3. Mô tả các bảng cơ sở dữ liệu' 'Heading2'))
$body.Add((P 'Quy ước: các bảng nghiệp vụ có trường id làm khóa chính và created_at, updated_at để theo dõi thời điểm tạo, cập nhật nếu migration khai báo timestamps.'))
$body.Add((Table @(
    @('Nhóm', 'Bảng', 'Trường và ràng buộc quan trọng'),
    @('Người dùng', 'users', 'name, email duy nhất, password, role admin/staff, is_active'),
    @('Người dùng', 'customer_accounts', 'customer_id duy nhất, email duy nhất, password, auth_version'),
    @('Sản phẩm', 'categories, brands, sizes, colors', 'name duy nhất'),
    @('Sản phẩm', 'products', 'category_id, brand_id, name, description, material, is_active, is_demo'),
    @('Sản phẩm', 'product_images', 'product_id, path, sort_order, is_illustration'),
    @('Sản phẩm', 'product_variants', 'product_id, size_id, color_id, sku duy nhất, price, stock, reserved_stock'),
    @('Đối tác', 'suppliers, customers', 'name, phone, email, address'),
    @('Nhập hàng', 'purchase_orders', 'supplier_id, user_id, status, total, note, confirmed_at'),
    @('Nhập hàng', 'purchase_order_items', 'purchase_order_id, product_variant_id, quantity, unit_cost'),
    @('Bán hàng', 'sales_orders', 'customer, channel, status, tiền hàng, coupon, QR, giao vận, token'),
    @('Bán hàng', 'sales_order_items', 'sales_order_id, product_variant_id, sku, quantity, unit_price'),
    @('Kho', 'inventory_movements', 'product_variant_id, kind, quantity, balance_after, reference'),
    @('Kho', 'inventory_adjustments', 'số dư trước/sau, lý do, request_token duy nhất'),
    @('Thanh toán', 'payments', 'sales_order_id duy nhất, method, amount, bank_reference, refund_reference'),
    @('Khách hàng', 'coupons, wishlists, product_reviews, support_requests', 'Ưu đãi, yêu thích, đánh giá, yêu cầu đổi/trả'),
    @('Theo dõi', 'order_events, order_messages, sales_returns', 'Lịch sử đơn, email và phiếu trả hàng')
) @(1400, 2500, 5100)))
$body.Add((P '3.4. Thiết kế ràng buộc nghiệp vụ' 'Heading2'))
foreach ($item in @('Mỗi tổ hợp product-size-color chỉ được tồn tại một biến thể.', 'SKU và email tài khoản là duy nhất.', 'Mỗi đơn chỉ có tối đa một bản ghi thanh toán và một phiếu trả hàng.', 'Một tài khoản chỉ có thể yêu thích một sản phẩm một lần.', 'Một khách hàng chỉ đánh giá một lần trên mỗi sản phẩm.', 'Các bảng chi tiết chứng từ lưu snapshot tên sản phẩm, SKU và đơn giá tại thời điểm phát sinh.', 'Phần lớn khóa ngoại nghiệp vụ dùng restrict on delete để bảo toàn lịch sử.')) { $body.Add((Bullet $item)) }
$body.Add((P '3.5. Thiết kế giao diện' 'Heading2'))
$body.Add((P 'Hệ thống có hai khu vực giao diện chính. Khu vực khách hàng gồm trang chủ, catalog, chi tiết sản phẩm, giỏ hàng, checkout, thanh toán, theo dõi đơn và tài khoản. Khu vực quản trị gồm dashboard, sản phẩm, dữ liệu nền, nhập hàng, đơn hàng, tồn kho, coupon, đổi trả, chăm sóc khách hàng và báo cáo.'))
$body.Add((P 'Kết luận chương 3' 'Heading2'))
$body.Add((P 'Thiết kế hệ thống bảo đảm dữ liệu được tổ chức nhất quán, hỗ trợ đầy đủ các quy trình nhập, bán, giữ hàng, thanh toán, trả hàng và chăm sóc khách hàng.'))

$body.Add((P 'CHƯƠNG 4. CÀI ĐẶT HỆ THỐNG' 'Heading1' 'center' $true $true))
$body.Add((P '4.1. Cài đặt xác thực và phân quyền' 'Heading2'))
$body.Add((P 'Hệ thống tách tài khoản nhân viên và tài khoản khách hàng. Nhân viên đăng nhập qua guard mặc định, khách hàng dùng guard customer. Middleware kiểm tra trạng thái hoạt động của nhân viên và quyền admin/staff trước khi cho phép truy cập chức năng.'))
$body.Add((P '4.2. Cài đặt quản lý sản phẩm' 'Heading2'))
$body.Add((P 'Quản trị viên tạo sản phẩm, chọn danh mục và thương hiệu, nhập thông tin mô tả, chất liệu, lưu ý form giày, hướng dẫn bảo quản và chọn size. Mỗi sản phẩm có thể chứa tối đa tám ảnh. Biến thể được tạo từ SKU, size, màu, giá bán, ngưỡng tồn thấp và trạng thái hoạt động.'))
$body.Add((P '4.3. Cài đặt giỏ hàng và checkout' 'Heading2'))
$body.Add((P 'Giỏ hàng được lưu trong session. Khi thêm hoặc cập nhật sản phẩm, hệ thống kiểm tra biến thể còn hoạt động và số lượng không vượt tồn có thể bán. Khi checkout, hệ thống xác thực checkout token, tải lại giá và tồn kho từ CSDL, sau đó tạo đơn hàng trong transaction.'))
$body.Add((P '4.4. Cài đặt thanh toán, giữ hàng và giao vận' 'Heading2'))
$body.Add((P 'Đơn QR sử dụng thông tin ngân hàng đã cấu hình để tạo payload VietQR. Hệ thống tăng reserved_stock cho các biến thể của đơn QR. Khi nhân viên đối soát đúng số tiền và mã giao dịch, hệ thống ghi nhận payment. Các trạng thái giao hàng được cập nhật tuần tự từ pending đến delivered; đơn QR chỉ được giao sau khi đã đối soát tiền.'))
$body.Add((P '4.5. Cài đặt nhập hàng, bán hàng và kho' 'Heading2'))
$body.Add((P 'Xác nhận phiếu nhập làm tăng stock và tạo inventory movement. Hoàn tất đơn bán kiểm tra tồn, giảm stock, tạo payment và lịch sử kho trong cùng transaction. Quản trị viên có thể điều chỉnh tồn bằng số lượng âm hoặc dương, có lý do và lưu số dư trước/sau.'))
$body.Add((P '4.6. Cài đặt đổi trả và chăm sóc khách hàng' 'Heading2'))
$body.Add((P 'Khách hàng chỉ có thể đánh giá khi đã mua sản phẩm trong đơn hoàn tất. Đánh giá chờ quản trị viên duyệt trước khi xuất hiện công khai. Khách hàng cũng có thể gửi yêu cầu đổi size hoặc trả hàng; nhân viên cập nhật trạng thái và phản hồi. Khi trả hàng được ghi nhận, quản trị viên có thể hoàn tiền và chọn hoàn nhập kho.'))
$body.Add((P '4.7. Cài đặt báo cáo' 'Heading2'))
$body.Add((P 'Dashboard hiển thị số sản phẩm, tồn kho, đơn chờ, đơn hoàn tất trong ngày, cảnh báo tồn thấp và doanh thu. Báo cáo theo khoảng thời gian tổng hợp doanh thu, giảm giá, phí giao hàng, hoàn tiền, tiền đã thu, tiền trả trước và danh sách biến thể bán chạy.'))
$body.Add((P 'Kết luận chương 4' 'Heading2'))
$body.Add((P 'Các chức năng đã được cài đặt theo cấu trúc MVC và được tách thành các service nghiệp vụ nhằm bảo đảm mã nguồn dễ bảo trì, kiểm soát tốt giao dịch và nhất quán dữ liệu.'))

$body.Add((P 'CHƯƠNG 5. KIỂM THỬ VÀ ĐÁNH GIÁ HỆ THỐNG' 'Heading1' 'center' $true $true))
$body.Add((P '5.1. Mục tiêu kiểm thử' 'Heading2'))
$body.Add((P 'Kiểm thử nhằm xác định hệ thống đáp ứng yêu cầu nghiệp vụ, xử lý đúng dữ liệu đầu vào, bảo đảm phân quyền và hạn chế sai lệch tồn kho. Source đã có các feature test cho luồng cửa hàng, catalog, khách hàng, thanh toán QR, dữ liệu demo và trợ lý tư vấn.'))
$body.Add((P '5.2. Các trường hợp kiểm thử tiêu biểu' 'Heading2'))
$body.Add((Table @(
    @('Mã', 'Chức năng', 'Kết quả mong đợi'),
    @('TC01', 'Đăng nhập nhân viên', 'Đúng thông tin thì chuyển đến dashboard; sai thông tin thì báo lỗi'),
    @('TC02', 'Phân quyền', 'Staff không truy cập được các chức năng chỉ dành cho admin'),
    @('TC03', 'Tạo biến thể', 'Không lưu được biến thể trùng product-size-color hoặc SKU'),
    @('TC04', 'Giỏ hàng', 'Không cho thêm số lượng vượt tồn có thể bán'),
    @('TC05', 'Coupon', 'Không áp dụng được mã hết hạn, hết lượt hoặc không đủ điều kiện'),
    @('TC06', 'Checkout', 'Không tạo trùng đơn khi gửi lại cùng checkout token'),
    @('TC07', 'Xác nhận nhập', 'Tồn kho tăng và có lịch sử kho'),
    @('TC08', 'Hoàn tất đơn', 'Tồn kho giảm, thanh toán và lịch sử kho được tạo'),
    @('TC09', 'Đơn QR hết hạn', 'Đơn bị hủy và hàng giữ được giải phóng'),
    @('TC10', 'Trả hàng', 'Có thể hoàn tiền và hoàn nhập kho nếu được chọn')
) @(1000, 2900, 5100)))
$body.Add((P '5.3. Đánh giá kết quả' 'Heading2'))
$body.Add((P 'Hệ thống đáp ứng các nghiệp vụ chính của cửa hàng giày: quản lý sản phẩm theo biến thể, nhập hàng, bán hàng, tồn kho, khách hàng, thanh toán, giao vận, đổi trả và báo cáo. Việc dùng transaction, ràng buộc unique, phân quyền và lịch sử kho giúp giảm rủi ro sai lệch dữ liệu trong các luồng quan trọng.'))
$body.Add((P '5.4. Hạn chế' 'Heading2'))
foreach ($item in @('Chưa đối soát thanh toán ngân hàng tự động.', 'Chưa tích hợp API giao hàng thực tế.', 'Chưa hỗ trợ đa chi nhánh và đa kho.', 'Chưa có quét mã vạch, máy in hóa đơn và ứng dụng di động.', 'Chưa có mô hình dự báo nhu cầu nhập hàng.')) { $body.Add((Bullet $item)) }
$body.Add((P 'Kết luận chương 5' 'Heading2'))
$body.Add((P 'Chương 5 đã trình bày mục tiêu kiểm thử, các trường hợp kiểm thử tiêu biểu và đánh giá hệ thống. Các hạn chế được xác định là cơ sở cho hướng phát triển tiếp theo.'))

$body.Add((P 'KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN' 'Heading1' 'center' $true $true))
$body.Add((P '1. Kết luận' 'Heading2'))
$body.Add((P 'Đề tài đã xây dựng được website quản lý và bán hàng cửa hàng giày, hỗ trợ cả nghiệp vụ nội bộ và trải nghiệm mua sắm trực tuyến. Hệ thống quản lý sản phẩm theo biến thể SKU, tồn kho, nhập hàng, bán tại quầy, đơn online, coupon, thanh toán QR, vận chuyển, đổi trả, chăm sóc khách hàng và báo cáo.'))
$body.Add((P 'Điểm nổi bật của hệ thống là kiểm soát tồn kho theo biến thể, cơ chế giữ hàng cho đơn QR, lưu lịch sử biến động kho, bảo toàn lịch sử giao dịch, tách xác thực khách hàng và nhân viên, cùng cơ chế phân quyền rõ ràng.'))
$body.Add((P '2. Hướng phát triển' 'Heading2'))
foreach ($item in @('Tích hợp API ngân hàng để đối soát tự động.', 'Tích hợp API đơn vị vận chuyển và tạo vận đơn.', 'Hỗ trợ nhiều chi nhánh, nhiều kho và điều chuyển hàng.', 'Tích hợp barcode, máy in hóa đơn và thiết bị POS.', 'Bổ sung tích điểm, hạng thành viên và khuyến mãi nâng cao.', 'Phát triển ứng dụng di động và dashboard dự báo tồn kho.')) { $body.Add((Bullet $item)) }

$body.Add((P 'TÀI LIỆU THAM KHẢO' 'Heading1' 'center' $true $true))
foreach ($item in @('Laravel Documentation, https://laravel.com/docs', 'PHP Documentation, https://www.php.net/docs.php', 'Tailwind CSS Documentation, https://tailwindcss.com/docs', 'Vite Documentation, https://vite.dev/guide/', 'MySQL Documentation, https://dev.mysql.com/doc/', 'OWASP Foundation, OWASP Top 10, https://owasp.org/www-project-top-ten/')) { $body.Add((P $item 'Normal' 'both')) }

$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"><w:body>' + ($body -join '') + $sectPr + '</w:body></w:document>'

$zip = [System.IO.Compression.ZipFile]::Open($output, [System.IO.Compression.ZipArchiveMode]::Update)
try {
    $old = $zip.GetEntry('word/document.xml')
    $old.Delete()
    $new = $zip.CreateEntry('word/document.xml', [System.IO.Compression.CompressionLevel]::Optimal)
    $writer = [System.IO.StreamWriter]::new($new.Open(), [System.Text.UTF8Encoding]::new($false))
    $writer.Write($xml)
    $writer.Dispose()

    $settings = $zip.GetEntry('word/settings.xml')
    if ($settings) {
        $reader = [System.IO.StreamReader]::new($settings.Open())
        [xml]$settingsXml = $reader.ReadToEnd()
        $reader.Dispose()
        $settingsNs = [System.Xml.XmlNamespaceManager]::new($settingsXml.NameTable)
        $settingsNs.AddNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main')
        if (-not $settingsXml.SelectSingleNode('//w:updateFields', $settingsNs)) {
            $node = $settingsXml.CreateElement('w', 'updateFields', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main')
            $attr = $settingsXml.CreateAttribute('w', 'val', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main')
            $attr.Value = 'true'
            [void]$node.Attributes.Append($attr)
            [void]$settingsXml.DocumentElement.AppendChild($node)
        }
        $settings.Delete()
        $newSettings = $zip.CreateEntry('word/settings.xml', [System.IO.Compression.CompressionLevel]::Optimal)
        $settingsWriter = [System.IO.StreamWriter]::new($newSettings.Open(), [System.Text.UTF8Encoding]::new($false))
        $settingsXml.Save($settingsWriter)
        $settingsWriter.Dispose()
    }
} finally {
    $zip.Dispose()
}

Write-Output $output
