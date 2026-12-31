# Đồng bộ giá và đánh giá sàn

Hệ thống chỉ nhận dữ liệu từ API/feed mà tài khoản của bạn được sàn hoặc mạng affiliate cấp quyền. Không dùng HTML scraping hay API nội bộ không công bố.

## Payload chuẩn

Gửi vào ô JSON ở trang quản trị hoặc để endpoint `MARKETPLACE_CATALOG_ENDPOINT` trả về cấu trúc sau:

```json
{
  "offers": [{
    "marketplace": "shopee",
    "external_product_id": "123456",
    "title": "Tên trên sàn",
    "product_url": "https://...",
    "affiliate_url": "https://...",
    "price": 199000,
    "original_price": 249000,
    "currency": "VND",
    "rating_average": 4.8,
    "reviews_count": 230,
    "inventory": 12,
    "reviews": [{
      "external_review_id": "review-1",
      "author_name": "Khách hàng",
      "rating": 5,
      "content": "Đánh giá đã được API/feed cho phép trả về.",
      "reviewed_at": "2026-08-10T09:00:00+07:00"
    }]
  }]
}
```

## Chạy tự động

1. Xin quyền API/data feed từ chương trình affiliate hoặc Open Platform của từng sàn; tạo lớp adapter/endpoint bên ngoài để chuẩn hóa về payload trên.
2. Khai báo `MARKETPLACE_CATALOG_ENDPOINT`, `MARKETPLACE_API_TOKEN`, và (nếu cần) `MARKETPLACE_ALLOWED` trong `.env`.
3. Chạy thử: `php artisan marketplace:sync --product=1`.
4. Đặt cron gọi `php artisan schedule:run` mỗi phút; lịch đồng bộ trong `Kernel.php` sẽ chạy mỗi 6 giờ.

Token không được đưa vào form, mã nguồn, hay Git.
