<div align="center">

# CodeVault Store

**Nền tảng bán mã nguồn tự vận hành — PHP 8.3 thuần chuẩn MVC · Zero Dependencies · Sẵn sàng triển khai thực tế**

[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Database](https://img.shields.io/badge/Database-MySQL%208%20%7C%20SQLite-4479A1?style=flat-square&logo=mysql&logoColor=white)](#cài-đặt--chạy-nhanh-local)
[![Auth](https://img.shields.io/badge/Auth-Google%20OAuth%202.0%20%7C%20Email%20OTP-EA4335?style=flat-square&logo=google&logoColor=white)](#cấu-hình-vận-hành-admin--cấu-hình)
[![Payment](https://img.shields.io/badge/Payment-VietQR%20%7C%20SePay%20%7C%20Casso%20%7C%20VNPay-0D9468?style=flat-square)](#cấu-hình-vận-hành-admin--cấu-hình)
[![Tests](https://img.shields.io/badge/Tests-15%2F15%20Passing-10B981?style=flat-square)](#kiểm-thử-tự-động)

[Tính năng](#-tính-năng-nổi-bật) · [Cài đặt nhanh](#-cài-đặt--chạy-nhanh-local) · [Cấu hình](#-cấu-hình-vận-hành-admin--cấu-hình) · [Deploy Production](#-triển-khai-production-hosting--vps) · [Kiểm thử](#-kiểm-thử-tự-động)

</div>

---

## Giới thiệu

**CodeVault Store** là hệ thống website bán mã nguồn theo mô hình **chủ shop tự đăng bán và vận hành độc lập**, được xây dựng bằng **PHP 8.3 thuần** theo kiến trúc **MVC + Service + Repository + PDO** — không phụ thuộc framework nặng, chạy mượt ngay trên Shared Hosting, Laragon hoặc VPS.

Chỉ cần cấu hình thông tin cửa hàng trong trang Admin và upload gói `.zip` sản phẩm là có thể đưa vào vận hành thực tế ngay lập tức.

---

## ✨ Tính năng nổi bật

### 1. Giao diện Architectural Editorial & Trải nghiệm mua hàng
- **Light-First Editorial + Obsidian Dark Mode**: Thiết kế gốc sắc nét với nút chuyển Sáng/Tối không chớp màn hình (lưu `localStorage`).
- **Horizontal Hero & Dual-Track Infinite Marquee**: Hero nằm ngang với thanh chọn nhanh 3 sản phẩm nổi bật cùng dải băng chuyền công nghệ & cam kết chạy liên tục mượt mà.
- **Trang chi tiết sản phẩm dạng bài viết dài (Rich Article)**:
  - Hỗ trợ tiêu đề `H2/H3`, in đậm/nghiêng, danh sách, bảng so sánh, hộp ghi chú, nhúng video **YouTube** và **upload ảnh chèn trực tiếp vào giữa bài viết**.
  - Tự động sinh **Mục lục bài viết (Table of Contents)** và phóng to ảnh bằng `<dialog>` lightbox.
  - Hiển thị link Demo trang khách/Admin, tài khoản Demo có nút **Copy 1 chạm**, Changelog, FAQ và đánh giá xác thực từ người đã mua.
- **Chuẩn SEO sẵn sàng**: Tự động sinh `/sitemap.xml`, `robots.txt`, thẻ OpenGraph và Canonical URL.

### 2. Xác thực & Tài khoản hiện đại
- **Google OAuth 2.0**: Đăng nhập / đăng ký một chạm với Google (tự động liên kết tài khoản theo email).
- **Email + Mật khẩu & Email OTP**: Hỗ trợ đăng nhập nhanh không cần mật khẩu bằng mã xác thực 6 chữ số gửi qua SMTP (Gmail miễn phí, Brevo, Resend...).
- **Khôi phục mật khẩu qua Email**: Luồng quên mật khẩu bảo mật bằng mã 6 số có giới hạn số lần nhập sai & hết hạn sau 10 phút.
- **Chống brute-force & CSRF**: Tích hợp `RateLimiter` và token CSRF trên mọi form.

### 3. Thanh toán tự động & Giao mã nguồn bảo mật
- **VietQR động**: Tự sinh mã QR kèm đúng số tiền và mã đơn hàng, tự động kiểm tra trạng thái thanh toán mỗi 5 giây.
- **Webhook đối soát tự động 24/7**:
  - **SePay Webhook** (`POST /api/webhooks/sepay`) & **Casso Batch Webhook** (`POST /api/webhooks/casso`) — xử lý idempotent, tự động khôi phục đơn thanh toán trễ (`EXPIRED → PAID`).
  - **VNPay** ký `HMAC-SHA512` (hỗ trợ đầy đủ Return URL & IPN).
  - **Duyệt tay Admin** & **Mô phỏng thanh toán** (khóa cứng `403` khi `APP_ENV=production`).
- **Mã giảm giá (Coupon)**: Giảm theo `%` (có trần giảm tối đa) hoặc số tiền cố định, **xem trước số tiền giảm ngay tại giỏ hàng**, tự hoàn lượt khi đơn hủy/hết hạn.
- **Giao file `.zip` & License Key bảo mật**:
  - Tệp `.zip` lưu ngoài thư mục public tại `storage/packages/` (bị chặn truy cập trực tiếp), chỉ stream tải khi đơn hàng `PAID` và License đang `ACTIVE`.
  - Tự sinh **License Key** (`CVLT-XXXX-XXXX-XXXX`), khách tự gắn tên miền trong Thư viện và có trang **Tra cứu bản quyền công khai** (`/license-check`).

### 4. Trang Quản trị (Admin Console) đầy đủ vận hành
- **Dashboard KPI & Biểu đồ doanh thu 14 ngày** + **Go-Live Readiness Checklist** kiểm tra 6 hạng mục trước khi public.
- **CRUD đầy đủ**: Mã nguồn (trình soạn thảo bài viết có Live Preview, upload `.zip`, thumbnail, gallery, xóa an toàn), Danh mục (thêm/sửa nhanh/ẩn/xóa), Đơn hàng (duyệt/hủy/hoàn tiền/thu hồi license), Mã giảm giá, Khách hàng, Kiểm duyệt đánh giá.
- **Quản lý cấu hình mã hóa**: Toàn bộ khóa bí mật (Webhook Secret, VNPay Hash Secret, SMTP Password, Google Client Secret) được mã hóa **AES-256-GCM** trong cơ sở dữ liệu.

---

## 📁 Cấu trúc thư mục

```text
codevault-store/
├── app/
│   ├── Controllers/         # Storefront, Auth, Cart, Checkout, Library, Webhook & Admin/*
│   ├── Core/                # Router, Request, Response, Database, Auth, Csrf, Session, RateLimiter
│   ├── Repositories/        # Tầng truy vấn PDO (MySQL & SQLite)
│   ├── Services/            # Nghiệp vụ: Auth, GoogleOAuth, Mail (SMTP), ArticleRenderer, Payment, VietQR, VNPay...
│   ├── Views/               # Templates PHP (layouts, partials, storefront, auth, orders, admin)
│   └── helpers.php          # Helper định dạng tiền tệ, slug, SVG icon, cache-busting asset()
├── database/
│   ├── schema.sql           # Schema MySQL 8 (utf8mb4, MEDIUMTEXT cho bài viết dài)
│   ├── schema_sqlite.sql    # Schema SQLite cho chạy nhanh & test tự động
│   ├── migrate.php          # Khởi tạo database & seed dữ liệu mẫu
│   ├── seeder.php           # Dữ liệu mẫu ban đầu
│   └── expire_orders.php    # Cronjob tự hủy đơn quá hạn & hoàn lượt coupon
├── public/                  # Document Root duy nhất public ra internet
│   ├── assets/              # CSS & JS thuần (zero build step)
│   ├── index.php            # Front Controller & định nghĩa routes
│   ├── router.php           # Router cho PHP built-in server
│   ├── robots.txt           # Cấu hình SEO robots
│   └── .htaccess            # Rewrite rule cho Apache
├── storage/                 # Private: packages (.zip), sessions, logs
└── tests/
    └── run.php              # Bộ kiểm thử tự động 15 test cases (SQLite in-memory)
```

---

## 🚀 Cài đặt & Chạy nhanh (Local)

### Yêu cầu hệ thống
- **PHP >= 8.2** (khuyên dùng **PHP 8.3+**) với các extension: `pdo_mysql` (hoặc `pdo_sqlite`), `openssl`, `fileinfo`, `mbstring`, `curl`.
- **MySQL 8 / MariaDB** (hoặc dùng **SQLite** không cần cài MySQL).

### Các bước chạy

1. **Clone dự án & tạo file môi trường `.env`:**
   ```bash
   git clone https://github.com/<your-username>/codevault-store.git
   cd codevault-store
   cp .env.example .env
   ```
   - Dùng **MySQL**: giữ `DB_DRIVER=mysql`, kiểm tra lại `DB_PORT` (`3306` hoặc `4406` trên Laragon), `DB_USERNAME`, `DB_PASSWORD`.
   - Chạy thử ngay **không cần bật MySQL**: đổi `DB_DRIVER=sqlite` trong `.env`.

2. **Khởi tạo cơ sở dữ liệu & dữ liệu mẫu:**
   ```bash
   php database/migrate.php
   ```
   *(Để khởi tạo bảng trống cho production không nạp dữ liệu mẫu, chạy `php database/migrate.php --no-seed`.)*

3. **Khởi chạy server local:**
   ```bash
   php -S 127.0.0.1:8000 -t public public/router.php
   ```
   Truy cập tại: **http://127.0.0.1:8000**

### Tài khoản & Mã giảm giá mẫu (khi chạy có seed)

| Vai trò | Username | Mật khẩu |
|---|---|---|
| **ADMIN** | `admin` | `Admin@123` |
| **CUSTOMER** | `customer` | `Customer@123` |

- Mã giảm giá demo: `CODEVAULT10` (giảm 10%, tối đa 300.000₫) · `WELCOME100K` (giảm 100.000₫).

---

## ⚙️ Cấu hình vận hành (`Admin → Cấu hình`)

Sau khi đăng nhập Admin tại `/admin/settings`, bạn có thể cấu hình toàn bộ trực tiếp trên giao diện web:

1. **VietQR & SePay / Casso**: Điền mã ngân hàng (`MB`, `VCB`, `TCB`...), số tài khoản, tên chủ TK và dán Webhook Secret. URL Webhook đã được hiển thị sẵn để copy.
2. **VNPay**: Điền `TMN Code`, `Hash Secret` và copy Return URL / IPN URL cấu hình trên cổng VNPay.
3. **Email SMTP (miễn phí với Gmail)**:
   - Host: `smtp.gmail.com` · Port: `587` · Mã hóa: `STARTTLS`
   - Username: Gmail của bạn · Password: **App Password 16 ký tự** của Google.
   - Bấm **Gửi mail thử** ngay cuối trang để xác nhận.
4. **Google OAuth 2.0**:
   - Tạo **OAuth 2.0 Client ID (Web application)** tại Google Cloud Console.
   - Copy **Authorized Redirect URI** (`https://domain.com/auth/google/callback`) từ `/admin/settings` dán vào Google Console.
   - Điền `Google Client ID` & `Google Client Secret` rồi lưu.

---

## 🌐 Triển khai Production (Hosting / VPS)

1. Upload mã nguồn và **trỏ Document Root của tên miền vào thư mục `public/`** (để bảo vệ tuyệt đối `.env` và `storage/packages/`).
2. Cập nhật `.env` cho môi trường thật:
   ```dotenv
   APP_ENV=production
   APP_URL=https://tenmiencuaban.com
   APP_KEY=base64:thay-bang-chuoi-bi-mat-ngau-nhien-32-ky-tu
   ALLOW_PAYMENT_SIMULATION=false
   ```
3. Đảm bảo thư mục `storage/` và `public/uploads/` có quyền ghi, và tăng `upload_max_filesize` / `post_max_size` lên `100M` trong `php.ini` nếu upload gói `.zip` lớn.
4. Tạo **Cronjob** tự hủy đơn quá hạn mỗi 5 phút:
   ```cron
   */5 * * * * php /path/to/codevault-store/database/expire_orders.php
   ```
5. Đổi mật khẩu Admin mặc định tại `/account/profile` và hoàn tất **Go-Live Checklist** trên `/admin`.

---

## 🔌 API & Webhook Endpoints

| Method | Endpoint | Mô tả |
|---|---|---|
| `GET` | `/api/health` | Kiểm tra trạng thái sống của hệ thống |
| `GET` | `/api/orders/{code}/status` | Kiểm tra trạng thái đơn hàng (VietQR polling) |
| `POST` | `/api/cart/coupon-preview` | Xem trước mức giảm giá của coupon tại giỏ hàng |
| `POST` | `/api/webhooks/sepay` | Nhận webhook đối soát tự động từ SePay |
| `POST` | `/api/webhooks/casso` | Nhận batch webhook đối soát từ Casso |
| `GET` | `/api/webhooks/vnpay-ipn` | Nhận IPN ký HMAC-SHA512 từ VNPay |
| `GET` | `/auth/google` · `/auth/google/callback` | Luồng xác thực Google OAuth 2.0 |
| `GET` | `/sitemap.xml` | Sitemap động cho công cụ tìm kiếm |

---

## 🧪 Kiểm thử tự động

Dự án tích hợp sẵn bộ test chạy trên **SQLite in-memory** (không ảnh hưởng database thật):

```bash
php tests/run.php
```

Bao phủ 15 kịch bản trọng yếu: phân quyền đăng ký, mã hóa AES-256-GCM settings, ẩn đường dẫn file private, tính coupon, checkout + hết hạn hoàn coupon + khôi phục đơn từ webhook SePay trễ, tải file bảo mật & đánh giá xác thực, Casso & VNPay HMAC-SHA512, khóa simulator trên production, VietQR, Email OTP, khôi phục mật khẩu, Google OAuth, Go-Live Checklist và chống XSS của trình render bài viết.

---

## 🔒 Bảo mật

- Mọi mật khẩu băm bằng `PASSWORD_BCRYPT`; toàn bộ khóa thanh toán/SMTP/OAuth mã hóa **AES-256-GCM**.
- Toàn bộ truy vấn sử dụng **PDO Prepared Statements** chống SQL Injection.
- Bảo vệ **CSRF**, **Rate Limiting** đăng nhập/OTP, session cookie `HttpOnly` + `SameSite=Lax`.
- Trình hiển thị bài viết (`ArticleRenderer`) escape HTML gốc và chặn `javascript:` URL chống XSS.

---

## 📄 Giấy phép

Phát hành theo giấy phép **MIT** — bạn có thể tự do sử dụng, tùy biến và triển khai thương mại.
