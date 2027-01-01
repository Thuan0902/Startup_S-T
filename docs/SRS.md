# SRS - Đặc tả yêu cầu phần mềm

## Thông tin tài liệu

| Thuộc tính | Giá trị |
|---|---|
| Tên hệ thống | Website Affiliate & Product Recommendation |
| Phiên bản tài liệu | 1.4 - auto-approve sản phẩm, `content_creator`, bảo mật Analytics & MongoDB dashboard |
| Ngày | 31/12/2026 |
| Cơ sở | Mã nguồn, routes, models, migrations và kiểm thử hiện có |

> Tài liệu mô tả chức năng đã có trong mã nguồn và đánh dấu riêng những phần mới chỉ là khung hoặc chưa thể vận hành. Đây không phải cam kết rằng các API sàn đã kết nối thật.

## 1. Giới thiệu

### 1.1 Mục đích

Đặc tả các yêu cầu chức năng, dữ liệu, giao diện và vận hành của website để làm cơ sở thuyết trình, kiểm thử và phát triển tiếp.

### 1.2 Phạm vi sản phẩm

Website hỗ trợ giới thiệu sản phẩm bằng nội dung affiliate; khách truy cập có thể tìm kiếm sản phẩm/bài viết, xem chi tiết và mở liên kết tới sàn. Người dùng Free có thể tương tác nhưng không có quyền đăng bài. Người mua gói Pro/Plus được đăng bài viết (theo quota của gói) và sản phẩm ở trạng thái công khai ngay. Vai trò `content_creator` được cấp cho tài khoản VIP còn hạn hoặc đang có gói Pro/Plus; riêng `content_creator` có VIP còn hạn được đăng cả sản phẩm và bài viết mà không cần gói đăng bài. Quản trị viên quản lý nội dung, người dùng, giao dịch gói và có thể từ chối/ẩn nội dung vi phạm.

Website **không phải** sàn thương mại điện tử: không bán hàng hóa từ các sàn, không có giỏ hàng/đơn vận chuyển. VietQR được dùng để người dùng chuyển khoản mua gói đăng bài; admin đối chiếu tiền vào tài khoản và duyệt thủ công.

### 1.3 Thuật ngữ

- **Offer**: một chào bán của một sản phẩm trên một nền tảng thương mại điện tử.
- **Affiliate link**: đường dẫn đưa người dùng sang trang bán hàng bên ngoài.
- **Duyệt nội dung**: quản trị viên chuyển nội dung từ chờ duyệt sang được phép hiển thị.
- **Provider**: thành phần chuẩn hóa dữ liệu từ một nguồn giá.
- **Outbox**: bảng MySQL lưu sự kiện bền vững trước khi chuyển lịch sử/log sang MongoDB.

## 2. Mô tả tổng thể

### 2.1 Nhóm người dùng

| Vai trò | Chức năng chính |
|---|---|
| Khách | Xem nội dung đã công khai, tìm kiếm sản phẩm/bài viết và mở liên kết mua hàng. |
| Người dùng Free | Đăng nhập, xem hồ sơ/nội dung của mình, bình luận và đánh giá; không có quyền đăng bài. |
| Thành viên Pro/Plus | Được đăng bài viết công khai ngay trong giới hạn và thời hạn gói, đồng thời tạo sản phẩm công khai ngay. |
| Thành viên `content_creator` (VIP còn hạn) | Được tạo cả sản phẩm và bài viết công khai ngay theo thời hạn VIP, không cần subscription Pro/Plus. |
| Quản trị viên | Quản lý người dùng, gói/thanh toán, sản phẩm, bài viết, danh mục, dịp, nội dung trang; duyệt nội dung, nhập dữ liệu và thao tác đồng bộ giá. |

Quyền VIP cũ phụ thuộc trạng thái VIP và ngày hết hạn; quyền đăng bài phụ thuộc subscription đang hiệu lực và quota. Các thao tác quản trị được bảo vệ bằng `auth` và middleware `admin`.

### 2.2 Kiến trúc và môi trường

```text
Trình duyệt
  -> Laravel routes/controllers
  -> Services và Eloquent models
  -> MySQL: tài khoản, nội dung, gói, payment orders, subscriptions, quota, offer, analytics
  -> MongoDB: bình luận/đánh giá/hoạt động và đích lưu lịch sử đồng bộ
```

Ứng dụng là Laravel 9.x/PHP 8.x, giao diện dùng Blade và Bootstrap. Cấu hình hàng đợi Laravel hỗ trợ `sync`, `database` và các driver khác; driver thực tế phụ thuộc cấu hình môi trường. Muốn xử lý nền bằng worker, triển khai phải chọn queue driver bất đồng bộ phù hợp.

### 2.3 Giả định và ràng buộc

1. Người dùng cần trình duyệt và kết nối tới máy chủ ứng dụng.
2. Kết nối MySQL và MongoDB phải được cấu hình riêng trong môi trường triển khai.
3. OAuth Google cần cấu hình Client ID/Secret hợp lệ.
4. Provider giá của sàn chỉ được bật khi có API chính thức, quyền truy cập và thông tin xác thực hợp lệ.
5. Không scraping website sàn, không dùng endpoint không tài liệu hóa, và không dùng dữ liệu mock làm giá thật.
6. Admin phải cấu hình đúng mã ngân hàng/BIN, số tài khoản và tên chủ tài khoản nhận tiền trước khi mở checkout. Người dùng chỉ được cấp quyền sau khi admin xác nhận tiền đã vào tài khoản.

## 3. Yêu cầu chức năng

Trạng thái: **Có** = chức năng hiện hữu; **Một phần** = có giao diện/luồng hoặc khung nhưng còn điều kiện; **Chưa có** = không tìm thấy triển khai trong phạm vi mã nguồn đã phân tích.

| ID | Yêu cầu | Trạng thái hiện tại |
|---|---|---|
| FR-01 | Khách xem sản phẩm, bài viết đã được duyệt và đang hiển thị. | Có |
| FR-02 | Tìm kiếm sản phẩm, bài viết và dịp theo nội dung/từ khóa. | Có |
| FR-03 | Lọc nội dung theo danh mục, dịp và một số tiêu chí quản trị. | Có |
| FR-04 | Đăng ký/đăng nhập bằng tài khoản và đăng nhập Google OAuth. | Có; cần cấu hình OAuth ngoài môi trường |
| FR-05 | Người dùng đã đăng nhập có thể bình luận bài viết và đánh giá sản phẩm; chủ tài khoản sửa/xóa nội dung của mình, Admin xóa được nội dung người khác nhưng không sửa nội dung người khác. | Có |
| FR-06 | Người dùng đủ quyền (gói Pro/Plus còn hiệu lực hoặc `content_creator` có VIP còn hạn) được đăng bài viết và sản phẩm công khai ngay (`approved`, `status = 1`), không chờ admin duyệt. Khi tạo/cập nhật sản phẩm, link TikTok được phân tích `external_product_id` qua `TikTokShopProductLinkService`, bọc `DB::transaction()` và giữ lại offer/review không đổi. | Có |
| FR-07 | Admin tạo, xem, sửa, ẩn/hiện và xóa sản phẩm, bài viết, danh mục, dịp; quản lý một số thông tin người dùng. | Có |
| FR-08 | Admin duyệt/từ chối sản phẩm và bài viết (khi từ chối sẽ đặt `approval_status = rejected` và `status = 0`). Chỉ nội dung được duyệt và đang bật mới xuất hiện công khai. | Có |
| FR-09 | Admin nhập danh mục, dịp, sản phẩm và bài viết từ JSON, CSV hoặc XLSX; xem trước, xử lý dữ liệu trùng bằng bỏ qua/cập nhật. | Có |
| FR-10 | Admin nhập payload offer/review đã chuẩn hóa từ JSON hoặc nguồn feed được phép. | Có; không tự kết nối API sàn |
| FR-11 | Ghi nhận phiên truy cập, lượt nhấp qua route `web` (có session/CSRF, đếm click theo `session_id`) và hiển thị thống kê trong dashboard quản trị. Các endpoint `GET /api/analytics/*` (gồm `export-daily` có validate `date`) chỉ cho `admin` truy cập qua session web hoặc Sanctum token. | Có |
| FR-12 | Quản trị viên cập nhật một số nội dung/ảnh của các trang thông qua trình chỉnh sửa nội dung. | Có |
| FR-13 | Liên kết TikTok Shop hợp lệ được phân tích Product ID và dùng chung offer cho các bài viết cùng sản phẩm; việc theo dõi phụ thuộc số bài đã duyệt. | Có với luồng TikTok hiện tại |
| FR-14 | Đồng bộ giá định kỳ mỗi 6 giờ, đồng bộ thủ công, retry, giới hạn tốc độ, không ghi giá không hợp lệ và lưu lịch sử/log. | Một phần; luồng queue/scheduler và outbox đã có, nhưng API chính thức chưa triển khai/cấp quyền nên chưa có giá thật |
| FR-15 | Admin cấu hình API key/token của các sàn qua giao diện. | Chưa có giao diện cấu hình; bí mật phải được cung cấp qua môi trường triển khai |
| FR-16 | Người dùng tạo đơn VietQR cho gói Pro/Plus, chuyển khoản và gửi mã giao dịch; admin cấu hình tài khoản nhận tiền, đối chiếu sao kê rồi duyệt/từ chối; hệ thống chỉ cấp quyền sau khi duyệt. | Đã có luồng ứng dụng; cần cấu hình tài khoản nhận tiền |

### 3.1 Quy tắc nghiệp vụ

1. Tài khoản Free (0 VND) không có quyền đăng bài; Pro (299.000 VND) có tối đa 90 bài trong 30 ngày; Plus (3.200.000 VND) đăng không giới hạn trong 1 năm.
2. Bài viết và sản phẩm do người dùng đủ quyền gửi được tạo ở trạng thái `approved`, `status = 1` (migration `2026_12_28_000001_auto_approve_existing_pending_products` cũng tự động duyệt các sản phẩm `pending` cũ). Khi chủ sở hữu chỉnh sửa sản phẩm, sản phẩm cũng được đặt `approved`, `status = 1`, bảo toàn các `marketplace_offers`/`marketplace_reviews` không đổi và kiểm tra không chiếm offer của sản phẩm khác.
3. Chỉ nội dung có `approval_status = approved` và `status = 1` được phục vụ ở các trang công khai; admin có thể từ chối/ẩn bài viết hoặc sản phẩm (`approval_status = rejected`, `status = 0`).
4. Gói mua nối tiếp bắt đầu khi gói đang có kết thúc; không tự động gia hạn. Quota được ghi theo bài và gói để không tính lặp.
5. Tạo QR không tự xác nhận thanh toán. Đơn chuyển sang chờ duyệt sau khi người dùng gửi mã giao dịch; chỉ admin đã đối chiếu tiền vào đúng tài khoản và đúng số tiền mới được duyệt và cấp subscription.
6. Đơn có mã giao dịch và tài khoản nhận snapshot để đối chiếu kể cả khi admin đổi tài khoản VietQR sau đó. Callback/API phía trình duyệt không cấp quyền.
7. Hoàn tiền được ghi nhận sau khi admin đã xử lý ngoài ứng dụng; khi ghi nhận, quyền của subscription bị thu hồi nhưng bài đã đăng không bị xóa.
8. Migration `2026_12_30_000001_promote_vip_and_paid_users_to_content_creator` nâng tài khoản `user` đang có VIP còn hạn hoặc gói Pro/Plus đang hoạt động lên role `content_creator`.
9. Admin cấp VIP cho User Free tự chuyển role lên `content_creator`; Admin hủy VIP chỉ chuyển về `user` nếu không còn gói Pro/Plus đang hoạt động.
9. Offer được nhận diện bằng cặp `(marketplace, external_product_id)`; Product có thể liên kết với nhiều offer. Với TikTok Shop, `external_product_id` được trích xuất bằng `TikTokShopProductLinkService` ở cả luồng tạo bài viết, tạo sản phẩm và sửa sản phẩm.
10. Giá provider phải hợp lệ và lớn hơn 0 trước khi được ghi. Nếu provider lỗi, giá cũ không được thay bằng giá lỗi hoặc giá mock.
11. Sản phẩm chỉ đủ điều kiện theo dõi khi có bài viết đã duyệt sử dụng sản phẩm, nguồn sẵn sàng và tracking không bị tạm dừng.
12. Sản phẩm nhập mới hoặc cập nhật từ tài liệu được công khai ngay (`approved`, `status = 1`). Bài viết nhập mới hoặc cập nhật từ tài liệu được chuyển về chờ duyệt (`pending`, `status = 0`). Danh mục và dịp không yêu cầu duyệt.
13. Đăng ký công khai chỉ tạo role `user`. Admin đầu tiên được khởi tạo bằng `php artisan admin:bootstrap email@example.com`, chỉ khi chưa có admin và tài khoản đã tồn tại; admin tiếp theo được cấp qua khu vực quản lý người dùng.

## 4. Giao diện và tích hợp ngoài

### 4.1 Giao diện

- Trang công khai: trang chủ, tìm kiếm, sản phẩm, bài viết, dịp và trang hồ sơ.
- Trang quản trị: dashboard, quản lý nội dung, import tài liệu, duyệt bài/sản phẩm, người dùng và đồng bộ giá.
- Tải ảnh sản phẩm/bài viết; luồng gửi bài giới hạn tối đa 3 ảnh, mỗi ảnh tối đa 2 MB theo validation hiện có.
- Trang chọn gói, QR VietQR theo từng đơn, form gửi mã giao dịch, trang trạng thái và khu vực admin cấu hình tài khoản/duyệt đơn.

### 4.2 Tích hợp ngoài

| Hệ thống | Mục đích | Trạng thái |
|---|---|---|
| Google OAuth | Đăng nhập/đăng ký bằng Google | Có luồng; phụ thuộc cấu hình credentials |
| Shopee Open Platform | Lấy giá/catalog được cấp quyền | Provider khung; endpoint/API chưa triển khai |
| Lazada Open Platform | Lấy giá/catalog được cấp quyền | Provider khung; endpoint/API chưa triển khai |
| TikTok Shop Open Platform | Lấy giá/catalog được cấp quyền | Provider khung, `ready = false`; endpoint/API chưa triển khai |
| TikTools WebSocket | Không nằm trong tích hợp giá của hệ thống | Không sử dụng; không được xem là API giá TikTok Shop |
| VietQR image renderer | Tạo ảnh QR chuyển khoản có số tiền và nội dung mã đơn | Dùng endpoint ảnh công khai; không xử lý/không xác nhận tiền. Admin phải đối chiếu sao kê thủ công |

## 5. Yêu cầu dữ liệu

### 5.1 Các thực thể chính trong MySQL

- `users`: tài khoản, role, thông tin VIP và hồ sơ.
- `categories`, `occasions`: phân loại nội dung.
- `products`: thông tin sản phẩm, giá tổng quát, liên kết affiliate, trạng thái và chủ sở hữu.
- `articles`: bài viết, trạng thái duyệt, chủ sở hữu và dịp.
- `article_category`, `article_product`: quan hệ nhiều-nhiều; pivot sản phẩm có thể lưu URL đã gửi.
- `article_images`: ảnh bài viết.
- `marketplace_offers`: ID sản phẩm sàn, giá theo offer, URL, rating, trạng thái sync/tracking.
- `marketplace_reviews`: đánh giá nhập từ catalog/feed sàn, tách biệt với đánh giá người dùng.
- `click_analytics`, `user_sessions`, `page_contents`: analytics (lưu kèm `session_id` để đếm click chính xác theo từng phiên truy cập) và nội dung trang.
- `price_sync_outbox`: sự kiện chờ chuyển sang MongoDB.
- `posting_plans`, `payment_orders`, `payment_bank_accounts`, `posting_subscriptions`, `article_post_usages`: cấu hình gói, đơn VietQR duyệt thủ công, tài khoản nhận tiền và quota bài đăng.

### 5.2 Các collection MongoDB

- `comments`: bình luận công khai.
- `reviews`: đánh giá sản phẩm do người dùng gửi.
- `user_activities`: hoạt động xem bài viết/sản phẩm.
- `price_histories`, `price_sync_logs`, `price_sync_runs`: đích lưu lịch sử giá, log và phiên đồng bộ.

### 5.3 Quan hệ và toàn vẹn

- Một người dùng có thể gửi nhiều sản phẩm/bài viết.
- Một sản phẩm có thể gắn nhiều offer và xuất hiện trong nhiều bài viết.
- Một bài viết có thể gắn nhiều danh mục và sản phẩm.
- Offer duy nhất theo marketplace và external product ID.
- Dữ liệu nhập/sửa phải được validate; file tải lên chỉ chấp nhận loại và kích thước phù hợp.

## 6. Yêu cầu phi chức năng

| ID | Yêu cầu | Hiện trạng/ghi chú |
|---|---|---|
| NFR-01 Bảo mật | Admin phải đăng nhập và có role admin; form web dùng middleware/validation Laravel. | Có |
| NFR-02 Bảo vệ bí mật | Không lưu API secret/token trong source control; cấu hình bằng biến môi trường. | Thiết kế hỗ trợ; cần bảo vệ `.env` khi triển khai |
| NFR-03 Toàn vẹn dữ liệu | Các luồng nhiều bảng dùng transaction; chỉ admin xác nhận đơn sau khi đối chiếu tiền vào; đồng bộ giá chỉ cập nhật sau khi validate. | Có ở các luồng chính; cần kiểm thử đối soát vận hành |
| NFR-04 Khả năng mở rộng | Provider interface cho phép bổ sung nền tảng mới mà không phụ thuộc response của sàn khác. | Có ở mức kiến trúc |
| NFR-05 Khả năng phục hồi | Queue retry và MySQL outbox hỗ trợ gửi lại event MongoDB khi lỗi. | Có trong mã nguồn; cần xác nhận cấu hình worker và migration ở môi trường chạy |
| NFR-06 Hiệu năng | Danh sách quản trị có phân trang; một số danh sách công khai có giới hạn kết quả. | Có một phần; chưa có mục tiêu tải, phân trang thống nhất hoặc thời gian phản hồi định lượng |
| NFR-07 Khả năng dùng | Giao diện web responsive dựa trên Bootstrap. | Có; cần kiểm thử thủ công trên các thiết bị mục tiêu |
| NFR-08 Sao lưu/khôi phục | Quy trình, RPO/RTO và thời hạn lưu trữ chưa được đặc tả trong dự án. | Cần chủ dự án xác định |

## 7. Hạn chế và điểm cần xác nhận

1. **Đồng bộ giá thật chưa sẵn sàng:** provider Shopee, Lazada và TikTok Shop chưa gọi endpoint chính thức; credential không đủ để bật chức năng. Giá mock chỉ dành cho kiểm thử.
2. **Triển khai migration:** các migration mới (`price_sync_outbox`, tracking, gói/thanh toán, auto-approve sản phẩm `2026_12_28`, nâng role `content_creator` `2026_12_30`, thêm `click_analytics.session_id` `2026_12_31`) cần được kiểm tra trạng thái rồi mới chạy trên MySQL thật sau khi đã backup dữ liệu.
3. **Queue:** cấu hình mặc định trong `config/queue.php` là `sync` (`.env.example` đặt `QUEUE_CONNECTION=database`); để chạy nền cần cấu hình driver phù hợp và vận hành worker/scheduler.
4. **Nguồn comment:** giao diện công khai và Admin Dashboard hiện đã đồng bộ đọc bình luận từ MongoDB (`MongoComment`); nếu MongoDB tạm lỗi, dashboard hiển thị cảnh báo và không sập trang. Bảng MySQL `comments` cũ vẫn còn trong schema nếu chưa có kế hoạch dọn dữ liệu lịch sử.
5. **Đánh giá:** `reviews` của người dùng trên MongoDB khác `marketplace_reviews` nhập theo offer trên MySQL; giao diện và báo cáo cần phân biệt rõ.
6. **Quy trình khởi tạo admin:** lệnh bootstrap chỉ chạy nếu chưa tồn tại admin và tài khoản mục tiêu đã đăng ký; cần vận hành qua terminal máy chủ có kiểm soát.
7. **Yêu cầu chưa định lượng:** chưa có SLA, số người dùng đồng thời, giới hạn dung lượng lưu trữ, chính sách bảo mật dữ liệu cá nhân và thời hạn lưu analytics.
8. **Thanh toán:** tài khoản nhận tiền cần được admin cấu hình; endpoint tạo ảnh VietQR là dịch vụ ngoài nên phụ thuộc khả dụng/chính sách của đơn vị cung cấp. Ứng dụng không tự kiểm tra biến động số dư hoặc hoàn tiền qua ngân hàng.

## 8. Tiêu chí nghiệm thu đề xuất

1. Khách chỉ xem được sản phẩm/bài viết đã duyệt và đang hiển thị.
2. Free không thể đăng bài; Pro có tối đa 90 bài trong 30 ngày; Plus đăng không giới hạn trong một năm.
3. Admin có thể duyệt/từ chối và kết quả hiển thị đúng ở trang công khai.
4. Import JSON/CSV/XLSX hiển thị preview, báo lỗi theo dòng và xử lý trùng theo lựa chọn skip/update.
5. Offer trùng marketplace + external product ID không tạo bản ghi trùng.
6. Lỗi API, giá 0/âm hoặc dữ liệu không hợp lệ không làm mất giá cũ.
7. Khi API chính thức chưa sẵn sàng, giao diện phải hiển thị trạng thái chờ nguồn và không tuyên bố giá là dữ liệu thật.
8. Các thay đổi giá thật, khi provider được cấp quyền và kích hoạt, phải cập nhật offer, lưu lịch sử/log idempotent và có thể retry khi MongoDB tạm thời lỗi.
9. Admin route và `GET /api/analytics/*` không truy cập được bởi khách/người dùng thường (`401` khi chưa đăng nhập, `403` khi không phải `admin`); `export-daily` từ chối tham số `date` sai định dạng (`422`).
10. Không cấp quyền khi người dùng chỉ tạo QR hoặc gửi mã giao dịch; chỉ thao tác admin duyệt sau khi kiểm tra tiền vào đúng tài khoản mới kích hoạt subscription.
11. Gói mua nối tiếp bắt đầu sau gói đang có; Pro dừng nhận bài sau quota; Plus không áp dụng quota.
12. Refund đã xử lý và được admin ghi nhận thu hồi quyền đăng nhưng không xóa bài cũ.
13. Tạo/sửa sản phẩm bằng link TikTok hợp lệ lưu đúng `external_product_id`, giữ nguyên review khi sửa; link sai hoặc trùng sản phẩm khác bị từ chối mà không mất dữ liệu cũ.
14. Tracking analytics đếm `total_clicks` theo đúng `session_id` của phiên truy cập, không gộp click của khách ẩn danh khác.

Kiểm thử chạy trên SQLite in-memory để không ghi vào MySQL ứng dụng; cần chạy lại và cập nhật số lượng sau khi hoàn tất chuyển luồng sang VietQR thủ công. Đây chưa phải kiểm thử tải hoặc đối soát với ngân hàng thật.

## 9. Tài liệu và điểm vào mã nguồn

- Routes và middleware: [`../routes/web.php`](../routes/web.php)
- Models chính: [`../app/Models/`](../app/Models/)
- Quy tắc gửi bài/sản phẩm: [`../app/Http/Controllers/UserProfileController.php`](../app/Http/Controllers/UserProfileController.php)
- Nhập tài liệu: [`../app/Services/DocumentImportService.php`](../app/Services/DocumentImportService.php)
- Định danh link TikTok Shop: [`../app/Services/TikTokShopProductLinkService.php`](../app/Services/TikTokShopProductLinkService.php)
- Đồng bộ giá: [`../app/Services/ProductPriceService.php`](../app/Services/ProductPriceService.php), [`../config/price_sync.php`](../config/price_sync.php)
- Gói/thanh toán và API: [`../app/Services/SubscriptionPaymentService.php`](../app/Services/SubscriptionPaymentService.php), [`./POSTING_PAYMENT_API.md`](./POSTING_PAYMENT_API.md)
- Schema dữ liệu: [`../database/migrations/`](../database/migrations/)
