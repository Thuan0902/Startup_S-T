# WebAff — Website Affiliate & Product Recommendation

Ứng dụng web giới thiệu sản phẩm affiliate xây dựng trên **Laravel 9**, kết hợp **MySQL** (dữ liệu chính, gói đăng bài, thanh toán VietQR thủ công, marketplace offers, analytics) và **MongoDB** (bình luận bài viết, đánh giá người dùng, lịch sử hoạt động).

## Yêu cầu môi trường

- PHP `>= 8.0.2` (kèm extension `mongodb`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`)
- Composer
- Node.js & npm
- MySQL (hoặc XAMPP)
- MongoDB (`127.0.0.1:27017`)

## Cài đặt & chạy nhanh (Local)

```bash
# 1. Cài dependencies
composer install
npm install

# 2. Tạo file .env và app key
cp .env.example .env
php artisan key:generate

# 3. Cấu hình MySQL & MongoDB trong .env
#    DB_DATABASE, DB_USERNAME, DB_PASSWORD
#    MONGODB_URI=mongodb://127.0.0.1:27017
#    MONGODB_DATABASE=web_affiliate

# 4. Chạy migration và tạo symlink ảnh upload
php artisan migrate
php artisan storage:link

# 5. Build frontend và chạy server
npm run dev
php artisan serve
```

> Trên Windows PowerShell có thể dùng `copy .env.example .env` thay cho `cp`.

## Khởi tạo Admin đầu tiên

1. Đăng ký một tài khoản thường qua `/register`.
2. Cấp quyền admin bằng lệnh CLI (chỉ chạy được khi hệ thống chưa có admin):

```bash
php artisan admin:bootstrap email@example.com
```

## Chạy worker & scheduler (tùy chọn cho đồng bộ giá / cleanup analytics)

Trong `.env.example`, `QUEUE_CONNECTION=database`. Khi cần xử lý job nền và lịch tự động:

```bash
php artisan queue:work
php artisan schedule:run
```

## Chạy kiểm thử

Kiểm thử sử dụng SQLite in-memory (không ghi vào MySQL thật):

```bash
php artisan test
```

## Lưu ý hành vi hiện tại

- Sản phẩm và bài viết do tài khoản đủ quyền (gói Pro/Plus còn hạn hoặc `content_creator` có VIP còn hạn) gửi được **tự động công khai** (`approval_status = approved`, `status = 1`). Admin vẫn có thể từ chối/ẩn (`rejected`, `status = 0`).
- Tạo/sửa sản phẩm với link TikTok Shop trích xuất `external_product_id` qua `TikTokShopProductLinkService`, bọc `DB::transaction()` và giữ nguyên các offer/review không thay đổi.
- Bình luận bài viết (cả trang công khai lẫn Admin Dashboard) đọc từ MongoDB (`MongoComment`).
- `GET /api/analytics/*` chỉ cho phép `admin` (session web hoặc Sanctum token); tracking `POST /api/analytics/*` chạy qua middleware `web` (có session/CSRF) và đếm click theo `session_id`.
- API đồng bộ giá chính thức của Shopee/Lazada/TikTok Shop chưa được kết nối thật; không bật provider khi chưa có quyền truy cập và endpoint chính thức.

## Tài liệu liên quan

- [docs/SRS.md](docs/SRS.md) — Đặc tả yêu cầu phần mềm
- [docs/PROJECT_DOCUMENTATION.md](docs/PROJECT_DOCUMENTATION.md) — Tài liệu dự án đầy đủ
- [docs/PRODUCTION_READINESS.md](docs/PRODUCTION_READINESS.md) — Checklist trước khi triển khai production
- [docs/POSTING_PAYMENT_API.md](docs/POSTING_PAYMENT_API.md) — API gói đăng bài & VietQR
- [PRICE_SYNC_SETUP.md](PRICE_SYNC_SETUP.md) — Cấu hình đồng bộ giá
- [GOOGLE_OAUTH_SETUP.md](GOOGLE_OAUTH_SETUP.md) — Cấu hình đăng nhập Google
