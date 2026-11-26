$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$reportRoot = Split-Path -Parent $PSScriptRoot
$base = Join-Path $reportRoot 'deliverables\BAO CAO DO AN TOT NGHIEP DACN.docx'
$output = Join-Path $reportRoot 'deliverables\BAO CAO DO AN TOT NGHIEP DACN CO SO DO UML.docx'
$assetDir = Join-Path $env:TEMP 'dacn-uml-diagrams'
New-Item -ItemType Directory -Force -Path $assetDir | Out-Null

function Canvas([string]$file,[string]$title,[scriptblock]$draw) {
  $bmp=[System.Drawing.Bitmap]::new(1600,980); $g=[System.Drawing.Graphics]::FromImage($bmp)
  $g.SmoothingMode=[System.Drawing.Drawing2D.SmoothingMode]::AntiAlias; $g.Clear([System.Drawing.Color]::White)
  $f=[System.Drawing.Font]::new('Arial',24,[System.Drawing.FontStyle]::Bold); $g.DrawString($title,$f,[System.Drawing.Brushes]::MidnightBlue,35,25); $f.Dispose()
  & $draw $g; $path=Join-Path $assetDir $file; $bmp.Save($path,[System.Drawing.Imaging.ImageFormat]::Png); $g.Dispose(); $bmp.Dispose(); $path
}
function CenterText($g,$text,$x,$y,$w,$h,$size=13) {
  $font=[System.Drawing.Font]::new('Arial',$size); $fmt=[System.Drawing.StringFormat]::new(); $fmt.Alignment='Center';$fmt.LineAlignment='Center'
  $r=[System.Drawing.RectangleF]::new([single]$x,[single]$y,[single]$w,[single]$h);$g.DrawString($text,$font,[System.Drawing.Brushes]::Black,$r,$fmt);$font.Dispose();$fmt.Dispose()
}
function Action($g,$x,$y,$w,$h,$text) { $b=[System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#EAF2F8'));$p=[System.Drawing.Pen]::new([System.Drawing.Color]::SteelBlue,2);$path=[System.Drawing.Drawing2D.GraphicsPath]::new();$radius=16;$path.AddArc($x,$y,$radius,$radius,180,90);$path.AddArc($x+$w-$radius,$y,$radius,$radius,270,90);$path.AddArc($x+$w-$radius,$y+$h-$radius,$radius,$radius,0,90);$path.AddArc($x,$y+$h-$radius,$radius,$radius,90,90);$path.CloseFigure();$g.FillPath($b,$path);$g.DrawPath($p,$path);CenterText $g $text $x $y $w $h; $path.Dispose();$b.Dispose();$p.Dispose() }
function Ellipse($g,$x,$y,$w,$h,$text) { $b=[System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#F8F9F9'));$p=[System.Drawing.Pen]::new([System.Drawing.Color]::SteelBlue,2);$g.FillEllipse($b,$x,$y,$w,$h);$g.DrawEllipse($p,$x,$y,$w,$h);CenterText $g $text $x $y $w $h; $b.Dispose();$p.Dispose() }
function Arrow($g,$x1,$y1,$x2,$y2,$label='') { $p=[System.Drawing.Pen]::new([System.Drawing.Color]::Black,2);$p.CustomEndCap=[System.Drawing.Drawing2D.AdjustableArrowCap]::new(4,6,$true);$g.DrawLine($p,$x1,$y1,$x2,$y2);if($label){$f=[System.Drawing.Font]::new('Arial',10);$g.DrawString($label,$f,[System.Drawing.Brushes]::DimGray,($x1+$x2)/2,($y1+$y2)/2-18);$f.Dispose()};$p.Dispose() }
function Assoc($g,$x1,$y1,$x2,$y2) { $p=[System.Drawing.Pen]::new([System.Drawing.Color]::Black,2);$g.DrawLine($p,$x1,$y1,$x2,$y2);$p.Dispose() }
function Diamond($g,$x,$y,$w,$h,$text) {$pts=[System.Drawing.Point[]]@([System.Drawing.Point]::new($x+$w/2,$y),[System.Drawing.Point]::new($x+$w,$y+$h/2),[System.Drawing.Point]::new($x+$w/2,$y+$h),[System.Drawing.Point]::new($x,$y+$h/2));$b=[System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#FFF2CC'));$p=[System.Drawing.Pen]::new([System.Drawing.Color]::DarkGoldenrod,2);$g.FillPolygon($b,$pts);$g.DrawPolygon($p,$pts);CenterText $g $text ($x+15) ($y+10) ($w-30) ($h-20);$b.Dispose();$p.Dispose()}
function Initial($g,$x,$y){$g.FillEllipse([System.Drawing.Brushes]::Black,$x,$y,22,22)}
function Final($g,$x,$y){$p=[System.Drawing.Pen]::new([System.Drawing.Color]::Black,2);$g.DrawEllipse($p,$x,$y,30,30);$g.FillEllipse([System.Drawing.Brushes]::Black,$x+8,$y+8,14,14);$p.Dispose()}
function Actor($g,$x,$y,$name){$p=[System.Drawing.Pen]::new([System.Drawing.Color]::Black,2);$g.DrawEllipse($p,$x+25,$y,30,30);$g.DrawLine($p,$x+40,$y+30,$x+40,$y+88);$g.DrawLine($p,$x+10,$y+52,$x+70,$y+52);$g.DrawLine($p,$x+40,$y+88,$x+12,$y+122);$g.DrawLine($p,$x+40,$y+88,$x+68,$y+122);CenterText $g $name $x ($y+130) 82 40 12;$p.Dispose()}
function Entity($g,$x,$y,$w,$name,$rows){$head=[System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#1F4E78'));$body=[System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#F7FBFF'));$p=[System.Drawing.Pen]::new([System.Drawing.Color]::SteelBlue,2);$h=40+($rows.Count*24);$g.FillRectangle($body,$x,$y,$w,$h);$g.FillRectangle($head,$x,$y,$w,34);$g.DrawRectangle($p,$x,$y,$w,$h);$f=[System.Drawing.Font]::new('Arial',12,[System.Drawing.FontStyle]::Bold);CenterText $g $name $x $y $w 34 12;$f.Dispose();for($i=0;$i -lt $rows.Count;$i++){ $font=[System.Drawing.Font]::new('Arial',10);$g.DrawString($rows[$i],$font,[System.Drawing.Brushes]::Black,$x+10,$y+42+($i*24));$font.Dispose()};$head.Dispose();$body.Dispose();$p.Dispose()}
function FigParagraph([string]$title,[string]$id,[string]$caption) {
  $heading = '<w:p><w:pPr><w:pStyle w:val="Heading2"/></w:pPr><w:r><w:t>' + $title + '</w:t></w:r></w:p>'
  $image = Picture $id $title
  $captionXml = '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:i/></w:rPr><w:t>' + $caption + '</w:t></w:r></w:p>'
  return $heading + $image + $captionXml
}
function Picture([string]$id,[string]$name) {$cx=5486400;$cy=3365500;'<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:drawing xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><wp:inline><wp:extent cx="'+$cx+'" cy="'+$cy+'"/><wp:docPr id="'+$id+'" name="'+$name+'"/><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr id="'+$id+'" name="'+$name+'"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="rId'+$id+'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'+$cx+'" cy="'+$cy+'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>'}

$imgs=@()
$imgs += Canvas 'uml-01-usecase.png' 'Hình 2.1. Sơ đồ Use Case tổng quát' {param($g)
  $p=[System.Drawing.Pen]::new([System.Drawing.Color]::Black,2);$g.DrawRectangle($p,240,110,1120,760);CenterText $g 'HỆ THỐNG QUẢN LÝ VÀ BÁN HÀNG CỬA HÀNG GIÀY' 500 120 600 30 14;$p.Dispose()
  Actor $g 70 210 'Khách vãng lai';Actor $g 70 550 'Khách hàng';Actor $g 1420 260 'Nhân viên';Actor $g 1420 600 'Quản trị viên'
  $ucs=@(@(390,210,'Xem / lọc sản phẩm'),@(690,210,'Giỏ hàng và checkout'),@(990,210,'Theo dõi đơn'),@(390,410,'Tài khoản / yêu thích'),@(690,410,'Đánh giá / hỗ trợ'),@(990,410,'Bán tại quầy'),@(540,640,'Nhập hàng / tồn kho'),@(870,640,'Sản phẩm / coupon / báo cáo'))
  foreach($u in $ucs){Ellipse $g $u[0] $u[1] 240 72 $u[2]};Assoc $g 155 260 390 246;Assoc $g 155 600 390 446;Assoc $g 155 600 690 446;Assoc $g 1420 320 1230 446;Assoc $g 1420 650 1110 676;Assoc $g 1420 650 780 676
}
$imgs += Canvas 'uml-02-erd.png' 'Hình 3.1. ERD theo ký pháp Crow Foot' {param($g)
  Entity $g 60 140 260 'PRODUCTS' @('PK id','FK category_id','FK brand_id','name, is_active');Entity $g 380 140 280 'PRODUCT_VARIANTS' @('PK id','FK product_id','FK size_id','FK color_id','sku, price, stock');Entity $g 760 140 280 'SALES_ORDER_ITEMS' @('PK id','FK sales_order_id','FK product_variant_id','quantity, unit_price');Entity $g 1140 140 280 'SALES_ORDERS' @('PK id','FK customer_id','FK coupon_id','status, total');Entity $g 60 590 260 'CUSTOMERS' @('PK id','name, phone, email');Entity $g 380 590 280 'CUSTOMER_ACCOUNTS' @('PK id','FK customer_id','email, password');Entity $g 760 590 280 'PURCHASE_ORDERS' @('PK id','FK supplier_id','FK user_id','status, total');Entity $g 1140 590 280 'PURCHASE_ORDER_ITEMS' @('PK id','FK purchase_order_id','FK product_variant_id','quantity, unit_cost');Entity $g 1140 800 280 'PAYMENTS' @('PK id','FK sales_order_id','method, amount, status')
  Assoc $g 320 235 380 235;CenterText $g '1' 330 205 30 25 10;CenterText $g 'N' 360 205 30 25 10
  Assoc $g 660 235 760 235;CenterText $g '1' 670 205 30 25 10;CenterText $g 'N' 730 205 30 25 10
  Assoc $g 1040 285 1140 285;CenterText $g 'N' 1050 295 30 25 10;CenterText $g '1' 1110 295 30 25 10
  Assoc $g 190 685 380 685;CenterText $g '1' 320 655 30 25 10;CenterText $g '0..1' 345 655 40 25 10
  Assoc $g 1040 685 1140 685;CenterText $g '1' 1050 655 30 25 10;CenterText $g 'N' 1110 655 30 25 10
  Assoc $g 1280 330 1280 800;CenterText $g '1' 1290 500 30 25 10;CenterText $g '0..1' 1290 770 45 25 10
}
$imgs += Canvas 'uml-03-online.png' 'Hình 2.2. Activity Diagram đặt hàng trực tuyến' {param($g)
 Initial $g 789 90;Arrow $g 800 112 800 165;Action $g 650 165 300 58 'Chọn biến thể và thêm giỏ';Arrow $g 800 223 800 285;Action $g 650 285 300 58 'Nhập thông tin và áp coupon';Arrow $g 800 343 800 405;Diamond $g 680 405 240 110 'Chọn thanh toán?';Arrow $g 680 460 420 460 'COD';Arrow $g 920 460 1180 460 'QR';Action $g 190 430 220 65 'Tạo đơn pending';Action $g 1080 430 230 65 'Giữ hàng reserved_stock';Arrow $g 300 495 650 620;Arrow $g 1195 495 950 620;Action $g 650 620 300 65 'Đối soát và cập nhật giao vận';Arrow $g 800 685 800 750;Action $g 650 750 300 65 'Giao thành công, xuất kho';Arrow $g 800 815 800 870;Final $g 785 870
}
$imgs += Canvas 'uml-04-purchase.png' 'Hình 2.3. Activity Diagram nhập hàng' {param($g)
 Initial $g 789 90;Arrow $g 800 112 800 165;Action $g 650 165 300 58 'Tạo phiếu nhập nháp';Arrow $g 800 223 800 285;Action $g 650 285 300 58 'Chọn nhà cung cấp và biến thể';Arrow $g 800 343 800 405;Action $g 650 405 300 58 'Nhập số lượng và đơn giá';Arrow $g 800 463 800 525;Diamond $g 680 525 240 110 'Xác nhận phiếu?';Arrow $g 680 580 410 580 'Không';Action $g 170 548 220 65 'Giữ trạng thái draft';Arrow $g 800 635 800 700 'Có';Action $g 620 700 360 65 'Tăng stock từng biến thể';Arrow $g 800 765 800 825;Action $g 620 825 360 60 'Ghi movement, confirmed';Arrow $g 800 885 800 920;Final $g 785 920
}
$imgs += Canvas 'uml-05-pos.png' 'Hình 2.4. Activity Diagram bán hàng tại quầy' {param($g)
 Initial $g 789 90;Arrow $g 800 112 800 165;Action $g 650 165 300 58 'Tạo đơn nháp';Arrow $g 800 223 800 285;Action $g 650 285 300 58 'Chọn biến thể và số lượng';Arrow $g 800 343 800 405;Action $g 650 405 300 58 'Chọn phương thức thanh toán';Arrow $g 800 463 800 525;Diamond $g 680 525 240 110 'Tồn kho đủ?';Arrow $g 680 580 420 580 'Không';Action $g 180 548 220 65 'Thông báo không đủ hàng';Arrow $g 800 635 800 700 'Có';Action $g 620 700 360 65 'Trừ stock, tạo payment';Arrow $g 800 765 800 825;Action $g 620 825 360 60 'Ghi movement, completed';Arrow $g 800 885 800 920;Final $g 785 920
}
$imgs += Canvas 'uml-06-state.png' 'Hình 2.5. State Diagram đơn hàng' {param($g)
 Initial $g 80 450;Action $g 150 425 160 60 'draft (POS)';Action $g 390 425 160 60 'pending';Action $g 630 425 160 60 'confirmed';Action $g 870 425 160 60 'packing';Action $g 1110 425 160 60 'shipping';Action $g 1350 425 160 60 'delivered';Action $g 1350 700 160 60 'completed';Action $g 370 700 210 60 'cancelled / expired';Action $g 1030 700 260 60 'delivery_failed / returned';Arrow $g 102 461 150 455;Arrow $g 310 455 390 455;Arrow $g 550 455 630 455;Arrow $g 790 455 870 455;Arrow $g 1030 455 1110 455;Arrow $g 1270 455 1350 455;Arrow $g 1430 485 1430 700;Arrow $g 470 485 470 700 'Hủy / QR hết hạn';Arrow $g 1190 485 1160 700 'Giao thất bại';Arrow $g 1430 760 1430 870;Final $g 1415 870
}

if(Test-Path $output){Remove-Item $output -Force};Copy-Item $base $output
$zip=[System.IO.Compression.ZipFile]::Open($output,[System.IO.Compression.ZipArchiveMode]::Update)
try{$d=$zip.GetEntry('word/document.xml');$r=[System.IO.StreamReader]::new($d.Open());$xml=$r.ReadToEnd();$r.Dispose();$re=$zip.GetEntry('word/_rels/document.xml.rels');$r=[System.IO.StreamReader]::new($re.Open());$rels=$r.ReadToEnd();$r.Dispose();$max=([regex]::Matches($rels,'rId(\d+)')|ForEach-Object{[int]$_.Groups[1].Value}|Measure-Object -Maximum).Maximum;$id=$max+1;$append='<w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:t>PHỤ LỤC SƠ ĐỒ UML VÀ ERD</w:t></w:r></w:p>';$names=@('Use Case','ERD','Activity Online','Activity Nhập hàng','Activity POS','State Đơn hàng');for($i=0;$i -lt 6;$i++){ $file='uml-'+($i+1).ToString('00')+'-'+@('usecase','erd','online','purchase','pos','state')[$i]+'.png';$e=$zip.CreateEntry('word/media/'+$file);$s=$e.Open();$b=[IO.File]::ReadAllBytes($imgs[$i]);$s.Write($b,0,$b.Length);$s.Dispose();$rels=$rels.Replace('</Relationships>','<Relationship Id="rId'+$id+'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/'+$file+'"/></Relationships>');$append+=FigParagraph ('Phụ lục '+($i+1)+'. '+$names[$i]) $id $names[$i];$id++};$pos=$xml.LastIndexOf('<w:sectPr');$xml=$xml.Insert($pos,$append);$d.Delete();$e=$zip.CreateEntry('word/document.xml');$w=[System.IO.StreamWriter]::new($e.Open(),[Text.UTF8Encoding]::new($false));$w.Write($xml);$w.Dispose();$re.Delete();$e=$zip.CreateEntry('word/_rels/document.xml.rels');$w=[System.IO.StreamWriter]::new($e.Open(),[Text.UTF8Encoding]::new($false));$w.Write($rels);$w.Dispose()}finally{$zip.Dispose()}
Write-Output $output
