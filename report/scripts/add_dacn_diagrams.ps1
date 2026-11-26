$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
Add-Type -AssemblyName System.IO.Compression.FileSystem
Add-Type -AssemblyName System.IO.Compression

$reportRoot = Split-Path -Parent $PSScriptRoot
$base = Join-Path $reportRoot 'deliverables\BAO CAO DO AN TOT NGHIEP DACN.docx'
$output = Join-Path $reportRoot 'deliverables\BAO CAO DO AN TOT NGHIEP DACN CO SO DO.docx'
$assetDir = Join-Path $env:TEMP 'dacn-diagram-assets'
New-Item -ItemType Directory -Force -Path $assetDir | Out-Null

function New-Diagram([string]$Name, [string]$Title, [scriptblock]$Painter) {
    $bitmap = [System.Drawing.Bitmap]::new(1600, 980)
    $g = [System.Drawing.Graphics]::FromImage($bitmap)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit
    $g.Clear([System.Drawing.Color]::White)
    $titleFont = [System.Drawing.Font]::new('Arial', 24, [System.Drawing.FontStyle]::Bold)
    $g.DrawString($Title, $titleFont, [System.Drawing.Brushes]::MidnightBlue, 40, 25)
    & $Painter $g
    $path = Join-Path $assetDir $Name
    $bitmap.Save($path, [System.Drawing.Imaging.ImageFormat]::Png)
    $titleFont.Dispose(); $g.Dispose(); $bitmap.Dispose()
    return $path
}

function Box($g, [int]$x, [int]$y, [int]$w, [int]$h, [string]$text, [string]$fill = 'EAF2F8', [bool]$oval = $false) {
    $rect = [System.Drawing.Rectangle]::new($x,$y,$w,$h)
    $brush = [System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#' + $fill))
    $pen = [System.Drawing.Pen]::new([System.Drawing.Color]::FromArgb(48, 92, 128), 2)
    if ($oval) { $g.FillEllipse($brush,$rect); $g.DrawEllipse($pen,$rect) }
    else { $g.FillRectangle($brush,$rect); $g.DrawRectangle($pen,$rect) }
    $font = [System.Drawing.Font]::new('Arial', 13, [System.Drawing.FontStyle]::Regular)
    $format = [System.Drawing.StringFormat]::new(); $format.Alignment='Center'; $format.LineAlignment='Center'
    $rectf = [System.Drawing.RectangleF]::new([single]$x,[single]$y,[single]$w,[single]$h)
    $g.DrawString($text,$font,[System.Drawing.Brushes]::Black,$rectf,$format)
    $font.Dispose(); $format.Dispose(); $brush.Dispose(); $pen.Dispose()
}

function Arrow($g, [int]$x1, [int]$y1, [int]$x2, [int]$y2, [string]$label = '') {
    $pen = [System.Drawing.Pen]::new([System.Drawing.Color]::FromArgb(52, 73, 94), 2)
    $pen.CustomEndCap = [System.Drawing.Drawing2D.AdjustableArrowCap]::new(5,7,$true)
    $g.DrawLine($pen,$x1,$y1,$x2,$y2)
    if ($label) { $font=[System.Drawing.Font]::new('Arial',10); $g.DrawString($label,$font,[System.Drawing.Brushes]::DimGray,($x1+$x2)/2,($y1+$y2)/2-16); $font.Dispose() }
    $pen.Dispose()
}

function Diamond($g, [int]$x, [int]$y, [int]$w, [int]$h, [string]$text) {
    $points = [System.Drawing.Point[]]@([System.Drawing.Point]::new($x+$w/2,$y),[System.Drawing.Point]::new($x+$w,$y+$h/2),[System.Drawing.Point]::new($x+$w/2,$y+$h),[System.Drawing.Point]::new($x,$y+$h/2))
    $brush=[System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#FFF2CC')); $pen=[System.Drawing.Pen]::new([System.Drawing.Color]::FromArgb(173,125,0),2)
    $g.FillPolygon($brush,$points); $g.DrawPolygon($pen,$points)
    $font=[System.Drawing.Font]::new('Arial',12); $format=[System.Drawing.StringFormat]::new(); $format.Alignment='Center'; $format.LineAlignment='Center'
    $drawRect = [System.Drawing.RectangleF]::new([single]($x+16),[single]($y+12),[single]($w-32),[single]($h-24))
    $g.DrawString($text,$font,[System.Drawing.Brushes]::Black,$drawRect,$format)
    $font.Dispose();$format.Dispose();$brush.Dispose();$pen.Dispose()
}

$diagrams = @()
$diagrams += New-Diagram 'diagram-01-usecase.png' 'Hình 2.1. Sơ đồ Use Case tổng quát' {
    param($g)
    Box $g 70 180 190 90 'Khách vãng lai' 'D9EAF7' $true; Box $g 70 430 190 90 'Khách hàng' 'D9EAF7' $true
    Box $g 1340 250 190 90 'Nhân viên' 'D9EAF7' $true; Box $g 1340 520 190 90 'Quản trị viên' 'D9EAF7' $true
    $items=@(@(430,130,'Xem / lọc sản phẩm'),@(430,240,'Giỏ hàng và checkout'),@(430,350,'Theo dõi đơn và thanh toán'),@(760,130,'Tài khoản / yêu thích'),@(760,240,'Đánh giá / yêu cầu hỗ trợ'),@(760,350,'Bán tại quầy / đơn hàng'),@(430,510,'Nhập hàng / tồn kho'),@(760,510,'Sản phẩm / biến thể / coupon'),@(595,650,'Báo cáo / xuất CSV'))
    foreach($i in $items){Box $g $i[0] $i[1] 260 64 $i[2] 'EAF2F8'}
    Arrow $g 260 225 430 162; Arrow $g 260 225 430 272; Arrow $g 260 475 760 162; Arrow $g 260 475 760 272; Arrow $g 1340 295 1020 382; Arrow $g 1340 295 1020 542; Arrow $g 1340 565 1020 542; Arrow $g 1340 565 855 682
}
$diagrams += New-Diagram 'diagram-02-erd.png' 'Hình 3.1. ERD rút gọn của hệ thống' {
    param($g)
    $tables=@(@(80,150,'categories|brands|sizes|colors'),@(440,150,'products'),@(800,150,'product_variants'),@(1190,150,'product_images'),@(80,480,'suppliers'),@(440,430,'purchase_orders|purchase_order_items'),@(800,430,'sales_orders|sales_order_items'),@(1190,430,'payments|order_events|sales_returns'),@(80,760,'customers'),@(440,760,'customer_accounts'),@(800,760,'wishlists|product_reviews|support_requests'),@(1190,760,'users|inventory_movements'))
    foreach($t in $tables){Box $g $t[0] $t[1] 270 100 (($t[2] -replace '\|',"`n")) 'FCE4D6'}
    Arrow $g 350 200 440 200 '1-N'; Arrow $g 710 200 800 200 '1-N'; Arrow $g 1070 200 1190 200 '1-N'; Arrow $g 215 530 440 480 '1-N'; Arrow $g 710 480 800 480 '1-N'; Arrow $g 1070 480 1190 480 '1-1/N'; Arrow $g 215 810 440 810 '1-0..1'; Arrow $g 710 810 800 810 '1-N'; Arrow $g 935 760 935 530 'N-1'; Arrow $g 1330 760 1330 530 'N-1'; Arrow $g 935 430 935 250 'N-1'
}
$diagrams += New-Diagram 'diagram-03-online-order.png' 'Hình 2.2. Activity Diagram đặt hàng trực tuyến' {
    param($g)
    Box $g 650 100 300 58 'Khách chọn biến thể và thêm giỏ' 'E2F0D9'; Arrow $g 800 158 800 205
    Box $g 650 205 300 58 'Áp coupon và nhập thông tin nhận hàng' 'E2F0D9'; Arrow $g 800 263 800 310
    Diamond $g 670 310 260 110 'Phương thức thanh toán?'; Arrow $g 670 365 430 365 'COD'; Arrow $g 930 365 1170 365 'QR'
    Box $g 240 335 220 80 'Tạo đơn pending' 'D9EAF7'; Arrow $g 350 415 350 500
    Box $g 230 500 240 80 'Chờ cửa hàng xác nhận' 'D9EAF7'; Arrow $g 1170 365 1050 365; Box $g 1020 335 220 80 'Giữ hàng bằng reserved_stock' 'FFF2CC'; Arrow $g 1130 415 1130 500
    Box $g 1020 500 220 80 'Khách chuyển tiền và báo giao dịch' 'FFF2CC'; Arrow $g 1130 580 1000 680; Arrow $g 350 580 600 680
    Box $g 600 670 400 70 'Nhân viên đối soát và cập nhật giao vận' 'EAF2F8'; Arrow $g 800 740 800 790
    Box $g 600 790 400 70 'Giao thành công, xuất kho, completed' 'D9EAD3'
}
$diagrams += New-Diagram 'diagram-04-purchase.png' 'Hình 2.3. Activity Diagram nhập hàng' {
    param($g)
    Box $g 650 100 300 58 'Tạo phiếu nhập nháp' 'EAF2F8'; Arrow $g 800 158 800 220
    Box $g 650 220 300 58 'Chọn nhà cung cấp và biến thể' 'EAF2F8'; Arrow $g 800 278 800 340
    Box $g 650 340 300 58 'Nhập số lượng và đơn giá nhập' 'EAF2F8'; Arrow $g 800 398 800 460
    Diamond $g 680 460 240 105 'Xác nhận phiếu?'; Arrow $g 800 565 800 630 'Có'; Arrow $g 680 512 450 512 'Không'
    Box $g 220 475 210 70 'Giữ trạng thái nháp' 'F4CCCC'; Box $g 620 630 360 65 'Tăng stock từng biến thể' 'D9EAD3'; Arrow $g 800 695 800 755
    Box $g 620 755 360 65 'Ghi inventory_movements và confirmed' 'D9EAD3'
}
$diagrams += New-Diagram 'diagram-05-pos.png' 'Hình 2.4. Activity Diagram bán hàng tại quầy' {
    param($g)
    Box $g 650 100 300 58 'Nhân viên tạo đơn nháp' 'EAF2F8'; Arrow $g 800 158 800 220
    Box $g 650 220 300 58 'Chọn khách hàng và biến thể' 'EAF2F8'; Arrow $g 800 278 800 340
    Box $g 650 340 300 58 'Nhập số lượng và chọn thanh toán' 'EAF2F8'; Arrow $g 800 398 800 460
    Diamond $g 680 460 240 105 'Tồn kho có đủ?'; Arrow $g 680 512 430 512 'Không'; Arrow $g 800 565 800 630 'Có'
    Box $g 190 475 230 70 'Thông báo không đủ hàng' 'F4CCCC'; Box $g 620 630 360 65 'Trừ stock và tạo payment' 'D9EAD3'; Arrow $g 800 695 800 755
    Box $g 620 755 360 65 'Ghi lịch sử kho, đơn completed' 'D9EAD3'
}
$diagrams += New-Diagram 'diagram-06-order-state.png' 'Hình 2.5. Sơ đồ trạng thái đơn hàng' {
    param($g)
    Box $g 100 420 180 65 'draft (POS)' 'EAF2F8'; Box $g 360 420 180 65 'pending' 'FFF2CC'; Box $g 620 420 180 65 'confirmed' 'EAF2F8'; Box $g 880 420 180 65 'packing' 'EAF2F8'; Box $g 1140 420 180 65 'shipping' 'EAF2F8'; Box $g 1360 420 180 65 'delivered' 'D9EAD3'
    Arrow $g 280 452 360 452; Arrow $g 540 452 620 452; Arrow $g 800 452 880 452; Arrow $g 1060 452 1140 452; Arrow $g 1320 452 1360 452
    Box $g 1360 680 180 65 'completed' 'D9EAD3'; Arrow $g 1450 485 1450 680
    Box $g 360 700 220 65 'cancelled / expired' 'F4CCCC'; Arrow $g 450 485 470 700 'Hủy / QR hết hạn'
    Box $g 1040 700 240 65 'delivery_failed / returned_to_store' 'FCE4D6'; Arrow $g 1230 485 1160 700 'Giao thất bại'
    Box $g 1360 800 180 65 'sales_returns' 'FCE4D6'; Arrow $g 1450 745 1450 800 'Trả hàng'
}

function Escape-Xml([string]$value) { [System.Security.SecurityElement]::Escape($value) }
function TextParagraph([string]$text, [string]$style = 'Normal') { '<w:p><w:pPr><w:pStyle w:val="' + $style + '"/></w:pPr><w:r><w:t xml:space="preserve">' + (Escape-Xml $text) + '</w:t></w:r></w:p>' }
function DrawingParagraph([string]$relId, [int]$docId, [string]$name) {
    $cx=5486400; $cy=3365500
    return '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:drawing xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="' + $cx + '" cy="' + $cy + '"/><wp:docPr id="' + $docId + '" name="' + $name + '"/><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr id="' + $docId + '" name="' + $name + '"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="' + $relId + '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' + $cx + '" cy="' + $cy + '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>'
}

if (Test-Path -LiteralPath $output) { Remove-Item -LiteralPath $output -Force }
Copy-Item -LiteralPath $base -Destination $output
Add-Type -AssemblyName System.IO.Compression.FileSystem
$zip=[System.IO.Compression.ZipFile]::Open($output,[System.IO.Compression.ZipArchiveMode]::Update)
try {
    $docEntry=$zip.GetEntry('word/document.xml'); $reader=[System.IO.StreamReader]::new($docEntry.Open()); $docXml=$reader.ReadToEnd(); $reader.Dispose()
    $relsEntry=$zip.GetEntry('word/_rels/document.xml.rels'); $reader=[System.IO.StreamReader]::new($relsEntry.Open()); $relsXml=$reader.ReadToEnd(); $reader.Dispose()
    $ids=[regex]::Matches($relsXml,'Id="rId(\d+)"') | ForEach-Object {[int]$_.Groups[1].Value}; $next=if($ids){(($ids|Measure-Object -Maximum).Maximum+1)}else{1}
    $append=TextParagraph 'PHỤ LỤC SƠ ĐỒ HỆ THỐNG' 'Heading1'
    $titles=@('Sơ đồ Use Case tổng quát','ERD rút gọn của hệ thống','Activity Diagram đặt hàng trực tuyến','Activity Diagram nhập hàng','Activity Diagram bán hàng tại quầy','Sơ đồ trạng thái đơn hàng')
    for($i=0;$i -lt $diagrams.Count;$i++) {
        $rel='rId' + $next; $media='diagram-' + ($i+1).ToString('00') + '.png'; $entry=$zip.CreateEntry('word/media/' + $media,[System.IO.Compression.CompressionLevel]::Optimal); $stream=$entry.Open(); $bytes=[System.IO.File]::ReadAllBytes($diagrams[$i]); $stream.Write($bytes,0,$bytes.Length); $stream.Dispose()
        $relationship = '<Relationship Id="' + $rel + '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/' + $media + '"/>'
        $relsXml = $relsXml.Replace('</Relationships>', $relationship + '</Relationships>')
        $append += TextParagraph ('Phụ lục ' + ($i+1) + '. ' + $titles[$i]) 'Heading2'
        $append += DrawingParagraph $rel (100+$i) $media
        $next++
    }
    $idx=$docXml.LastIndexOf('<w:sectPr'); if($idx -lt 0){throw 'Không tìm thấy section properties trong document.xml'}; $docXml=$docXml.Insert($idx,$append)
    $docEntry.Delete(); $new=$zip.CreateEntry('word/document.xml',[System.IO.Compression.CompressionLevel]::Optimal); $writer=[System.IO.StreamWriter]::new($new.Open(),[System.Text.UTF8Encoding]::new($false)); $writer.Write($docXml); $writer.Dispose()
    $relsEntry.Delete(); $newRels=$zip.CreateEntry('word/_rels/document.xml.rels',[System.IO.Compression.CompressionLevel]::Optimal); $writer=[System.IO.StreamWriter]::new($newRels.Open(),[System.Text.UTF8Encoding]::new($false)); $writer.Write($relsXml); $writer.Dispose()
} finally { $zip.Dispose() }

Write-Output $output
