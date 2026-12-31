# Hướng dẫn đồng bộ giá sản phẩm

## Chế độ hiện tại

Giá TikTok Shop thật chưa thể đồng bộ vì dự án chưa có API TikTok Shop chính thức được cấp quyền và Provider chính thức chưa được triển khai. Sản phẩm được tạo từ link TikTok Shop sẽ hiển thị `Chờ nguồn API được cấp quyền`; giá hợp lệ hiện có không bị thay đổi.

`MockProductProvider` chỉ dành cho kiểm thử. Dữ liệu mock không được ghi vào giá sản phẩm hoặc lịch sử giá công khai. API key của TikTools WebSocket không phải API lấy giá sản phẩm TikTok Shop và không dùng cho Provider này.

Khi người dùng gửi bài kèm link sản phẩm:

1. Chỉ nhận link HTTPS TikTok Shop đầy đủ, không theo redirect/link rút gọn.
2. Trích Product ID từ URL và dùng unique key `(marketplace, external_product_id)` đã có ở `marketplace_offers`.
3. Link trùng sẽ tham chiếu sản phẩm/offer hiện có.
4. Bài chờ duyệt chưa kích hoạt tracking.
5. Duyệt/từ chối/xóa bài sẽ tính lại số bài đã duyệt sử dụng sản phẩm.
6. Chỉ sản phẩm có nguồn provider đã sẵn sàng mới được đưa vào queue định kỳ.

## Chạy queue

Mẫu cấu hình `.env.example` dùng queue database. Trước khi chạy, xác nhận `.env` đang dùng `QUEUE_CONNECTION=database`; nếu đang dùng `sync`, job chạy ngay trong request/command thay vì worker nền.

Sau khi xác nhận backup và database đã được khôi phục, chạy migration mới nếu còn pending:

```powershell
php artisan migrate:status
php artisan migrate
```

Sau đó chạy worker:

```powershell
php artisan queue:work --queue=price-sync --sleep=3 --tries=3
```

Scheduler chạy `price-sync:dispatch-outbox` mỗi phút để gửi các event đang chờ từ MySQL outbox sang MongoDB.

Giữ terminal này hoặc cấu hình Windows Task Scheduler để chạy worker liên tục.

## Khởi tạo quản trị viên đầu tiên

Đăng ký công khai luôn tạo tài khoản role `user`. Sau khi tạo tài khoản cần làm admin, chạy lệnh trong terminal trên máy chủ:

```powershell
php artisan admin:bootstrap email@example.com
```

Lệnh chỉ hoạt động khi chưa có admin nào và email đã thuộc một tài khoản hiện hữu. Các admin tiếp theo được cấp qua khu vực quản lý người dùng.

## Chạy đồng bộ

Khi đã có API chính thức và Provider được triển khai, chạy đồng bộ:

```powershell
php artisan price-sync:dispatch
```

Kiểm tra lịch tự động:

```powershell
php artisan schedule:list
php artisan schedule:run
```

Scheduler chạy `price-sync:dispatch` lúc 00:00, 06:00, 12:00 và 18:00.

Trên Windows production, cấu hình Task Scheduler chạy mỗi phút:

```text
php artisan schedule:run
```

## Kiểm tra MongoDB

Collections được tạo tự động:

- `price_histories`: lịch sử thay đổi giá
- `price_sync_logs`: kết quả từng lần đồng bộ
- `price_sync_runs`: phiên đồng bộ tổng
- `price_sync_outbox` (MySQL): outbox transactional để chuyển lịch sử/log sang MongoDB an toàn khi hai database không có transaction chung.

Kiểm tra bằng MongoDB Compass database `web_affiliate`.

## Cấu hình API chính thức

Không bật provider bằng cách đặt token đơn thuần. Trước tiên cần đăng ký TikTok Shop Open Platform, có quyền API phù hợp, đọc tài liệu endpoint/catalog chính thức, sau đó mới hoàn thiện chữ ký, OAuth/refresh token, xử lý giới hạn tốc độ và response mapping trong `app/Providers/TikTokShopProvider.php`.

Không commit `.env`, Access Token hoặc Secret vào Git.

Mọi dữ liệu thật phải vượt qua kiểm tra:

- Giá lớn hơn 0
- Currency hợp lệ
- External product ID hợp lệ
- Không ghi đè nếu provider lỗi

`phpunit.xml` dùng SQLite in-memory để test không can thiệp vào database MySQL của ứng dụng.
