# Tài liệu dự án - Website Affiliate & Product Recommendation

## 1. Tổng quan

Hệ thống là website affiliate/recommendation được xây dựng bằng Laravel 9, Blade, Bootstrap, MySQL và MongoDB.

Mục tiêu:

- Giới thiệu sản phẩm, bài viết và dịp.
- Tìm kiếm, lọc và mở liên kết affiliate tới sàn.
- Người dùng lưu yêu thích và chia sẻ danh sách.
- Sáng tạo nội dung đăng bài/sản phẩm theo quyền gói.
- Admin quản lý nội dung, tài khoản, thanh toán, import, analytics và MongoDB.
- Thanh toán gói bằng VietQR thủ công; admin đối chiếu sao kê.

Website không phải sàn thương mại điện tử. Không có giỏ hàng, thanh toán sản phẩm hoặc vận chuyển. Affiliate link đưa người dùng sang sàn ngoài.

## 2. Vai trò và quyền

| Vai trò | Quyền chính |
|---|---|
| Khách | Xem công khai, tìm kiếm, lọc, xem sản phẩm/bài viết/dịp, mở affiliate, xem favorites được chia sẻ. |
| User Free | Đăng nhập, cập nhật hồ sơ, yêu thích, bình luận/đánh giá, mua gói, gửi mã giao dịch. Không đăng bài/sản phẩm. |
| Sáng tạo nội dung | Có quyền tạo/sửa/xóa bài viết và sản phẩm khi có VIP còn hạn hoặc gói Pro/Plus còn hiệu lực. |
| Admin | Toàn quyền quản trị, phân quyền, cấp/hủy VIP, duyệt thanh toán, quản lý nội dung, import, MongoDB, analytics và đồng bộ giá. |

### 2.1. Quy tắc gói

- Free: không đăng bài/sản phẩm.
- Pro: 299.000 VND, 30 ngày, tối đa 90 bài.
- Plus: 3.200.000 VND, 1 năm, đăng bài không giới hạn.
- Sáng tạo nội dung có VIP còn hạn: được đăng bài/sản phẩm theo quyền VIP, không cần subscription Pro/Plus.
- Admin: đăng bài không giới hạn và tạo sản phẩm không giới hạn.
- Khi Admin cấp VIP cho User Free, tài khoản tự chuyển role `content_creator`.
- Khi Admin hủy VIP:
  - Không có gói Pro/Plus đang hoạt động → role trở về `user`.
  - Có gói Pro/Plus đang hoạt động → giữ `content_creator`.
- Mua gói Pro/Plus tự chuyển tài khoản lên `content_creator`.

## 3. Chức năng chính

### 3.1. Công khai

- Trang chủ.
- Tìm kiếm sản phẩm, bài viết và dịp.
- Lọc theo danh mục/dịp.
- Xem chi tiết sản phẩm/bài viết.
- Mở affiliate link.
- Xem giá theo sàn.
- Xem hồ sơ công khai.
- Xem favorites được chia sẻ.

### 3.2. Hồ sơ và favorites

- Cập nhật tên, bio, avatar.
- Xem bài viết/sản phẩm do mình tạo.
- Chủ sở hữu thấy cả nội dung chờ duyệt/ẩn.
- Người khác chỉ thấy nội dung công khai.
- Lưu/xóa favorite Product/Article/Occasion.
- Tạo link chia sẻ favorites.

### 3.3. Nội dung

- Sáng tạo nội dung tạo/sửa/xóa bài viết và sản phẩm.
- Bài viết gắn nhiều danh mục/sản phẩm.
- Sản phẩm gắn nhiều offer sàn.
- Bài viết đăng công khai ngay khi đủ quyền.
- Sản phẩm đăng công khai ngay khi đủ quyền.
- Admin có thể duyệt/từ chối/ẩn nội dung.
- Admin không sửa comment/review của người khác; chỉ sửa comment/review của chính mình.
- Admin vẫn xóa comment/review của người khác để quản trị.

### 3.4. Bình luận và đánh giá

- Bình luận bài viết dùng MongoDB `comments`.
- Đánh giá/bình luận sản phẩm dùng MongoDB `reviews`.
- Có avatar tài khoản.
- Không có avatar: hiển thị chữ cái đầu tên.
- Người dùng trả lời comment/review.
- Reply lồng dưới comment cha.
- Reply có `parent_id` và `reply_to_user_id`.
- Xóa comment/review cha xóa cả reply con.
- Review chính có rating; reply không tính rating.
- Điểm trung bình chỉ tính document có `rating`.

### 3.5. Thanh toán VietQR

- User chọn Pro/Plus.
- Tạo PaymentOrder.
- Snapshot tài khoản nhận tiền.
- Tạo ảnh QR VietQR.
- User chuyển khoản và gửi mã giao dịch.
- Admin đối chiếu sao kê.
- Admin duyệt → tạo PostingSubscription.
- Gói mới cộng nối tiếp sau gói đang còn hiệu lực.
- Admin từ chối → không cấp quyền.
- Admin ghi nhận refund → thu hồi quyền subscription; bài đã đăng không bị xóa.
- Không tự xác nhận tiền qua ngân hàng.

### 3.6. Admin

- Dashboard.
- Quản lý User/Role/VIP.
- Quản lý Category/Occasion.
- Quản lý Article/Product.
- Duyệt/từ chối nội dung.
- Cấu hình tài khoản VietQR.
- Duyệt/từ chối/refund payment order.
- Import JSON/CSV/XLSX.
- Import offer/review chuẩn hóa.
- Đồng bộ giá thủ công/queue.
- Xem MongoDB comments/reviews/activities.
- Analytics và xuất CSV.

## 4. Kiến trúc

```text
Trình duyệt / API Client
    -> Route web.php / api.php
    -> Middleware auth / guest / admin / CSRF / session
    -> Controller
    -> Service / Eloquent Model
    -> MySQL / MongoDB / Public Storage
    -> Blade View / Redirect / JSON Response
```

### 4.1. Routes

- `routes/web.php`: trang web, form, redirect, dashboard, Admin.
- `routes/api.php`: analytics API, posting plan/payment API.

### 4.2. Middleware

- `auth`: yêu cầu đăng nhập.
- `guest`: chỉ cho khách.
- `admin`: chỉ role admin.
- CSRF: bảo vệ form web.
- Session: lưu tracking session và authentication.

### 4.3. Controllers

- `UserProfileController`: profile, bài viết, sản phẩm.
- `ProductsController`: Admin sản phẩm.
- `ArticleController`: Admin bài viết.
- `PaymentController`: checkout/VietQR.
- `AdminPaymentOrderController`: duyệt thanh toán.
- `MongoCommentController`: comment bài viết.
- `ProductReviewController`: review/bình luận sản phẩm.
- `MongoAdminController`: Admin MongoDB.
- `AnalyticsController`: session/click analytics.
- `UsersController`: role/VIP.

### 4.4. Services

- `PostingEntitlementService`: quyền gói/VIP.
- `SubscriptionPaymentService`: thanh toán/gói.
- `VietQrService`: tạo URL QR.
- `DocumentImportService`: import JSON/CSV/XLSX.
- `TikTokShopProductLinkService`: parse TikTok link.
- `MarketplaceCatalogImporter`: import offer/review.
- `ProductPriceService`: đồng bộ giá.
- `ArticleProductTrackingService`: tracking usage.
- `PriceSyncStore`: ghi MongoDB price history/log.

### 4.5. Jobs/Scheduler

- `PublishPriceSyncOutboxJob`: gửi outbox sang MongoDB.
- Scheduler `price-sync:dispatch-outbox` mỗi phút.
- Queue driver production cần database/redis phù hợp; không dùng sync cho production.

## 5. Cơ sở dữ liệu

### 5.1. MySQL

Các bảng chính:

- `users`
- `categories`
- `occasions`
- `products`
- `articles`
- `article_category`
- `article_product`
- `article_images`
- `marketplace_offers`
- `marketplace_reviews`
- `posting_plans`
- `payment_orders`
- `payment_bank_accounts`
- `posting_subscriptions`
- `article_post_usages`
- `favorites`
- `user_sessions`
- `click_analytics`
- `role_change_logs`
- `price_sync_outbox`

### 5.2. MongoDB

- `comments`: bình luận bài viết.
- `reviews`: đánh giá/bình luận sản phẩm.
- `user_activities`: hoạt động xem.
- `price_histories`: lịch sử giá.
- `price_sync_logs`: log đồng bộ.
- `price_sync_runs`: phiên đồng bộ.

### 5.3. Public Storage

- ảnh sản phẩm
- ảnh bài viết
- avatar
- ảnh page content

## 6. API chính

### 6.1. Posting/payment API

- `GET /api/posting-plans`
- `GET /api/posting-subscription`
- `POST /api/payments/vietqr/orders`
- `POST /api/payments/{order_id}/submit-transfer`
- `GET /api/payments/{order_id}`

Chi tiết xem `docs/POSTING_PAYMENT_API.md`.

### 6.2. Analytics API

- `POST /api/analytics/start-session`
- `POST /api/analytics/record-click`
- `POST /api/analytics/end-session`
- `GET /api/analytics/daily`
- `GET /api/analytics/three-day`
- `GET /api/analytics/export-daily`

GET analytics chỉ Admin. Tracking POST đi qua web middleware/session/CSRF.

## 7. Tích hợp ngoài

### 7.1. Google OAuth

- Socialite redirect/callback.
- Tạo/link User.
- Role mới mặc định `user`.

### 7.2. VietQR

- Tạo URL ảnh QR.
- Không xác nhận tiền.
- Admin đối chiếu sao kê thủ công.

### 7.3. Provider sàn

- Shopee/Lazada/TikTok Shop có provider frame.
- API chính thức chưa được cấp quyền/endpoints chưa hoàn thiện.
- Không coi mock/placeholder là giá thật.

### 7.4. Ngân hàng

- Không có webhook/API ngân hàng.
- Admin đối chiếu thủ công.
- Refund xử lý ngoài ứng dụng trước khi Admin ghi nhận.

## 8. Bảo mật

- Admin route dùng `auth + admin`.
- Public registration không tạo Admin.
- Admin đầu tiên dùng CLI bootstrap.
- Password hash.
- CSRF form web.
- Sanctum API.
- API key/secret không commit.
- Không trả dữ liệu private trong shared favorites.
- Update comment/review:
  - Chủ sở hữu sửa được chính mình.
  - Admin không sửa comment/review của người khác.
  - Admin xóa được comment/review người khác.
- Upload ảnh validate image/max size.

## 9. Kiểm thử

Project có test Feature/Unit cho:

- Admin bootstrap.
- Role/permission.
- Free/Pro/Plus/content_creator.
- Payment/VietQR.
- Favorites/share.
- Import JSON/CSV/XLSX.
- TikTok link.
- Product update offer/review.
- Comment/review/avatar/reply.
- Analytics.
- Price sync.
- Mongo Admin dashboard.

Chạy:

```powershell
php artisan test
```

## 10. Hạn chế hiện tại

- API Provider Shopee/Lazada/TikTok Shop chưa hoạt động thật.
- Không có xác nhận tiền tự động qua ngân hàng.
- Không có webhook hoàn tiền.
- Queue production cần worker/scheduler.
- MongoDB cần cấu hình URI/database riêng.
- RPO/RTO và chính sách lưu dữ liệu chưa định lượng.
- Giao diện cần kiểm thử browser responsive thủ công.
- Dữ liệu practice MongoDB không phải dữ liệu thật.

## 11. Tài liệu liên quan

- `docs/SRS.md`: đặc tả yêu cầu.
- `docs/POSTING_PAYMENT_API.md`: API gói/VietQR.
- `docs/PRODUCTION_READINESS.md`: checklist production.
- `docs/mongodb-practice.md`: thực hành MongoDB.
- `docs/mongodb-viva-guide.md`: vấn đáp MongoDB.
- `docs/tiktok-shop-review-practice.md`: snapshot review mẫu.
- `README.md`: hướng dẫn project.
- `PRICE_SYNC_SETUP.md`: cấu hình đồng bộ giá.
- `GOOGLE_OAUTH_SETUP.md`: cấu hình Google OAuth.
