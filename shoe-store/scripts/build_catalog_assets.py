"""Original vector-style demo artwork and curated catalog; no manufacturer claims."""
from pathlib import Path
import json
from PIL import Image, ImageDraw, ImageFont, ImageFilter

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'public/assets/catalog'
OUT.mkdir(parents=True, exist_ok=True)
# name, brand, category, intended demo style, simulated upper
ROWS = [
('Air Force Everyday','Nike','Sneaker','Dáng cổ thấp tối giản, phối cùng jeans hoặc quần ống suông','Da tổng hợp'),
('Court Vision Low','Nike','Sneaker','Cảm hứng giày sân đấu cổ thấp, phù hợp phối đồ hằng ngày','Da tổng hợp và lớp lót vải'),
('Air Max Motion','Nike','Giày thể thao','Kiểu dáng thể thao nhiều lớp, dành cho trang phục năng động','Vải lưới phối lớp phủ tổng hợp'),
('Revolution Runner','Nike','Giày chạy bộ','Phong cách chạy bộ gọn nhẹ, dùng minh họa nhóm giày vận động','Vải lưới và lớp phủ tổng hợp'),
('Stan Smith Classic','Adidas','Sneaker','Phom cổ thấp thanh lịch, dễ phối sơ mi và quần chinos','Da tổng hợp và lớp lót vải'),
('Grand Court Base','Adidas','Sneaker','Dáng court cơ bản, phối cùng trang phục đi học và đi chơi','Da tổng hợp'),
('Runfalcon Daily','Adidas','Giày chạy bộ','Phong cách chạy bộ cho bộ sưu tập vận động hằng ngày','Vải lưới phối chất liệu tổng hợp'),
('Lite Racer Adapt','Adidas','Giày thể thao','Phom thể thao gọn, hướng đến trang phục thoải mái','Vải dệt và lớp phủ tổng hợp'),
('574 Heritage','New Balance','Sneaker','Phong cách retro nhiều mảng, hợp quần jeans và áo khoác','Vải lưới phối vật liệu giả da lộn'),
('327 Lifestyle','New Balance','Sneaker','Dáng lifestyle retro với các mảng phối màu tương phản','Vải dệt phối vật liệu giả da lộn'),
('Fresh Foam Arishi','New Balance','Giày chạy bộ','Kiểu dáng chạy bộ hiện đại cho nhóm sản phẩm vận động','Vải lưới và lớp phủ tổng hợp'),
('480 Court','New Balance','Sneaker','Phong cách court cổ thấp, dùng cho phối đồ đường phố','Da tổng hợp và lớp lót vải'),
('Chuck Taylor Low','Converse','Giày casual','Dáng vải cổ thấp quen thuộc, phối cùng jeans hoặc váy','Vải canvas'),
('Chuck 70 Canvas','Converse','Giày casual','Phong cách canvas cổ điển, phối cùng trang phục thường ngày','Vải canvas và viền cao su giả lập'),
('Star Player Classic','Converse','Sneaker','Dáng sneaker vải với các mảng thân giày tương phản','Vải canvas phối chất liệu tổng hợp'),
('Run Star Motion','Converse','Giày thời trang','Phom thời trang đế dày để tạo điểm nhấn cho trang phục','Vải canvas và đế tổng hợp giả lập'),
('Old Skool Essential','Vans','Giày casual','Phong cách skate cổ thấp, dễ kết hợp với trang phục đường phố','Vải canvas phối vật liệu giả da lộn'),
('Authentic Canvas','Vans','Giày casual','Dáng canvas ít chi tiết, phù hợp phong cách tối giản','Vải canvas'),
('Slip On Classic','Vans','Giày casual','Dáng xỏ chân không dây, dùng minh họa nhóm giày casual','Vải canvas và phần co giãn giả lập'),
('Sk8 Low Daily','Vans','Giày casual','Phom skate cổ thấp có lớp đệm cổ trong dữ liệu minh họa','Vải canvas phối chất liệu tổng hợp'),
('Caven Court','Puma','Sneaker','Cảm hứng court retro, phối cùng quần thể thao hoặc jeans','Da tổng hợp'),
('Smash Casual','Puma','Giày casual','Dáng casual gọn gàng cho bộ sưu tập mặc hằng ngày','Vật liệu giả da lộn và lớp lót vải'),
('RS Move Runner','Puma','Giày thể thao','Phong cách runner nhiều mảng, dành cho trang phục thể thao','Vải lưới phối chất liệu tổng hợp'),
('Suede Classic','Puma','Sneaker','Phong cách retro bề mặt mềm, phối cùng tông màu trung tính','Vật liệu giả da lộn'),
]
colors=['#315747','#bc714d','#3e536c','#8d635f','#5b704e','#9b8050']
manifest=[]
font='C:/Windows/Fonts/arial.ttf'
for i,(name,brand,category,style,material) in enumerate(ROWS):
    slug=name.lower().replace(' ','-')
    manifest.append(dict(name=name,brand=brand,category=category,slug=slug,
        description=f'{style}. Mẫu {name} thuộc bộ dữ liệu minh họa SOLE, không phải thông tin sản phẩm do hãng xác nhận. Chọn size, màu và xem giá, tồn có thể bán ở từng SKU bên dưới.',
        material=f'{material}; thông số mô phỏng, chưa được hãng xác nhận.',
        fit_note=('Phom xỏ chân trong dữ liệu demo; cần thử độ ôm ở mu chân.' if 'Slip On' in name else 'Phom cổ thấp trong dữ liệu demo; cần thử thực tế nếu chân bè hoặc mu cao.')+' Không cam kết vừa chân từ bảng size chung.',
        care_note=('Dùng bàn chải mềm khô cho bề mặt dạng da lộn; tránh ngâm và chất tẩy mạnh.' if 'lộn' in material else 'Lau nhẹ bằng khăn mềm, dùng sản phẩm vệ sinh phù hợp chất liệu; hong nơi thoáng mát, tránh ngâm nước và phơi nắng gắt.')+' Đây là gợi ý chăm sóc chung cho dữ liệu demo; ưu tiên hướng dẫn trên nhãn giày thực tế.',
        size_note='Chưa có bảng quy đổi chính thức của mẫu này. Đo cả hai chân, tham khảo bảng EU chung và xác nhận với cửa hàng trước khi chọn. Các lựa chọn đang bán là tổ hợp size–màu thực có trên hệ thống; size khác chưa được nhập kho.'))
    for view in ['side','top']:
        im=Image.new('RGB',(1280,920),'#f2f0e9'); d=ImageDraw.Draw(im)
        accent=colors[i//4]; upper=['#f9f7ee','#dedfd9','#e6dfd0','#c8d0ca'][i%4]
        d.ellipse((160,685,1130,780),fill='#dadbd1')
        if view=='side':
            # Intentionally generic original silhouette, no logo or copied brand marks.
            d.polygon([(170,590),(190,450),(260,385),(365,430),(420,350),(490,370),(565,465),(715,530),(910,560),(1050,605),(1100,650),(1080,690),(250,695),(165,655)],fill=upper)
            d.polygon([(195,455),(260,385),(365,430),(330,525),(260,565)],fill=accent)
            d.polygon([(360,520),(425,390),(475,400),(565,495),(660,535),(615,585),(470,570)],fill='#eae6dc')
            d.rounded_rectangle((165,635,1095,725),26,fill='#faf7ec',outline='#aaa99e',width=3)
            d.line([(180,700),(1080,700)],fill=accent,width=12)
            if category=='Giày thời trang':
                d.rounded_rectangle((170,705,1090,770),18,fill=accent)
            for j in range(4):
                x=475+j*34; y=448+j*27
                d.line([(x,y),(x+100,y-14)],fill='#9c9d92',width=13)
                d.line([(x,y-3),(x+100,y-17)],fill='white',width=7)
            d.line([(710,555),(890,580),(970,630)],fill=accent,width=7)
            for j in range(9):
                x=230+j*16; d.line([(x,650),(x,681)],fill='#d5d3c5',width=3)
            if i%3==0:
                for x in range(840,950,25):
                    for y in range(600,625,15): d.ellipse((x,y,x+5,y+5),fill='#9c9d92')
        else:
            d.ellipse((420,200,850,805),fill='#d5d7cc')
            d.rounded_rectangle((450,165,810,770),150,fill=upper,outline='#b6b8ad',width=5)
            d.ellipse((490,195,770,410),fill=accent)
            d.ellipse((520,220,740,380),fill='#343d36')
            d.rounded_rectangle((535,355,725,635),50,fill='#eae6dc')
            for j in range(6):
                y=385+j*37; d.line([(525,y),(735,y+18)],fill='#9c9d92',width=14); d.line([(525,y-2),(735,y+16)],fill='white',width=8)
            d.arc((475,580,785,755),0,180,fill=accent,width=7)
        d.text((65,55),'SOLE / DESIGN STUDY',font=ImageFont.truetype(font,25),fill=accent)
        d.text((65,105),name.upper(),font=ImageFont.truetype(font,34),fill='#263a2e')
        d.text((65,845),f'MINH HỌA DEMO  ·  {"GÓC NGANG" if view=="side" else "GÓC TRÊN"}  ·  {i+1:02}',font=ImageFont.truetype(font,23),fill='#626c60')
        im.resize((640,460),Image.Resampling.LANCZOS).save(OUT/f'{slug}-{view}.png',optimize=True)
data=ROOT/'database/data'; data.mkdir(parents=True,exist_ok=True)
(data/'shoe_catalog.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
print('Created 24 curated entries and 48 original demo illustrations.')
