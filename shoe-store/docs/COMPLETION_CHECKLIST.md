# Checklist hoan thien va bao ve do an

Cap nhat: 20/11/2026. Tai lieu nay la bang kiem nhanh cho buoi bao ve; khong thay the [DEMO.md](DEMO.md) va [TESTING.md](TESTING.md).

| Uu tien | Hang muc | Da co trong he thong | Cach chung minh nhanh |
|---|---|---|---|
| Rat cao | Don hang, thanh toan, kho | Khoa SKU, giu cho, ghi so kho, rollback transaction, xu ly huy/tra hang, QR doi soat | Tao don, quan sat ton/giu cho; chay `artisan test` |
| Rat cao | Chong gui lap | Token checkout/POS/dieu chinh, payment va movement chi ghi mot lan | Gui lai cung token; trinh bay test idempotency |
| Rat cao | Phan quyen | Khach, nhan vien va quan tri dung guard/role rieng; endpoint admin bi chan truc tiep | Dang nhap staff, thu mo Bao cao va sua San pham |
| Cao | Bao mat trinh duyet | Security header, CSRF, cookie HttpOnly/SameSite va cookie Secure tu bat o production | Kiem tra response header va cau hinh session |
| Rat cao | Kiem thu | Luong dung, loi, rollback, tranh chap ton, QR, doi tra va quyen | 111 tests, 1269 assertions tren SQLite va MySQL ngay 20/11/2026 |
| Cao | Bao cao va demo | Dashboard, bao cao doanh thu/hoan, ton, CSV chong cong thuc, 24 mau va 72 SKU demo | Mo Bao cao, chon khoang ngay, xuat CSV |
| Cao | Trai nghiem khach | Responsive, gio trong, thong bao loi, theo doi don, QR, khoa nut khi dang gui | Thu tren khung mobile; bam dat don/bao chuyen khoan |
| Trung binh | Cham soc khach | Danh gia sau mua co duyet, yeu cau doi/tra rieng tu, phan hoi cua nhan vien | Khach mo Tai khoan -> Doi size / tra hang |

## Kich ban demo 8 phut

1. Dang nhap admin va mo Dashboard: chi ra don cho xu ly, canh bao ton thap va doanh thu ngay.
2. Tu trang khach, loc san pham theo size/mau, them gio va dat mot don COD hoac QR.
3. Giai thich tong tien do server tinh; bam lai khong tao don thu hai do token va khoa nut giao dien.
4. Admin xac nhan don: giai thich ton so sach, hang giu cho va ton co the ban.
5. Cap nhat giao hang, hoan tat don; doi chieu payment va inventory movement.
6. Mo mot don da hoan tat, lap phieu tra; chi ra hoan tien khong bao gom phi giao va tuy chon nhap lai kho.
7. Mo Bao cao, chon khoang ngay va xuat CSV. Neu co tra hang trong ky, giai thich thuc thu co the am.
8. Dang nhap staff, thu truy cap Bao cao hoac sua San pham de minh chung phan quyen.

## Lenh kiem tra truoc khi trinh bay

```powershell
..\.tools\php\php.exe artisan test
node --check public\assets\app.js
```

Ket qua da xac minh ngay 20/11/2026: `111 passed`, `1269 assertions` tren SQLite va MySQL.

MySQL local cua du an da duoc kiem tra bang cac lenh duoi day. Khong dung database that cho test.

```powershell
..\.tools\php\php.exe vendor\phpunit\phpunit\phpunit --configuration phpunit.mysql.xml
..\.tools\php\php.exe scripts\check_concurrency.php --mysql
..\.tools\php\php.exe scripts\check_concurrency.php --mysql --same-order
```

Hai ket qua tranh chap MySQL da dat: hai don tranh doi SKU cuoi cho `completed` va `rejected`; hai process hoan tat cung mot don deu tra ve `completed` nhung chi tao `1` payment.

## Kiem tra file ban giao MySQL

Ngay 22/11/2026, `scripts/check_mysql_import.php` import thanh cong ca `sole_store_schema.sql` va `sole_store_demo.sql` vao `sole_store_test` tren MySQL 8.0.46. Ban demo sau import co 24 san pham, 34 don, 5 loai, 6 thuong hieu, 48 anh chup web co ghi nguon, 1 danh gia, 1 yeu cau ho tro va 1 email outbox.

`scripts/verify_data.php` doi chieu database trinh dien `sole_store`: 24 san pham, 72 SKU, 4 nha cung cap, 5 phieu nhap, 34 don va 30 payment; `errors` rong.

## San sang trinh bay

Ngay 22/11/2026, `artisan route:cache` va `artisan view:cache` deu thanh cong; du an co 89 route ung dung. Cache da duoc xoa sau khi kiem tra de lan chay tiep theo luon nap cau hinh hien tai.

`artisan store:services-status` xac nhan AI, VietQR va SMTP chua co cau hinh dich vu that tren may. Website van hoat dong an toan voi tra cuu danh muc, COD va email noi bo; khong tuyen bo da ket noi AI, ngan hang hay SMTP that.

## Gioi han can noi ro

- VietQR tao ma va nhan thong bao, nhan vien doi soat theo sao ke; chua co webhook ngan hang.
- Van chuyen do nhan vien cap nhat; chua ket noi API don vi van chuyen.
- Bao cao la doanh thu, hoan tien va dong tien; chua tinh gia von hay loi nhuan.
- Doi/tra hien xu ly toan don; doi size duoc xu ly bang phieu tra va don moi.
