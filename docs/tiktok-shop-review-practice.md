# Thực hành snapshot đánh giá TikTok Shop (dữ liệu mẫu)

> **Cảnh báo:** các document do hướng dẫn này tạo là dữ liệu tổng hợp để học MongoDB, không được lấy từ TikTok/TikHub. Chúng không đại diện cho sản phẩm, người mua hay đánh giá thật. `sample_data: true`, `data_source: synthetic_practice_data`, `sync_status: sample`, ID giả và domain `.invalid` giúp nhận diện chúng. Không đưa các document này vào database ứng dụng `web_affiliate` hoặc hiển thị như đánh giá thật.

## Database thực hành

Script [seed_tiktok_review_practice.php](../database/mongodb/seed_tiktok_review_practice.php) ghi vào database riêng `web_affiliate_tiktok_practice`, không xóa collection/database, không thay đổi MySQL và không gọi API bên ngoài. Nếu collection đã có dữ liệu, script bỏ qua collection đó.

Chạy tại thư mục gốc project bằng PowerShell:

```powershell
php database\mongodb\seed_tiktok_review_practice.php
```

Sau đó trong MongoDB Compass kết nối `mongodb://127.0.0.1:27017`, refresh danh sách database và mở:

```text
web_affiliate_tiktok_practice
├── product_rating_snapshots
└── product_review_sync_logs
```

Nếu dùng MongoDB Shell (`mongosh`), có thể xem dữ liệu:

```javascript
use web_affiliate_tiktok_practice
db.product_rating_snapshots.find().pretty()
db.product_review_sync_logs.find().pretty()
```

### Snapshot mẫu

Script chèn một snapshot tổng hợp với `product_id: 900001`, năm review ví dụ và điểm trung bình minh họa `4.8`. Giá trị này **không phải dữ liệu TikTok thật**. Trường `last_synced_at` cũng chỉ là timestamp minh họa; trạng thái `sample` xác nhận chưa hề đồng bộ API.

Các trường dự kiến khi tích hợp:

| Trường | Mục đích |
|---|---|
| `product_id` | ID sản phẩm MySQL; sample dùng ID giả `900001` |
| `platform` | Nền tảng, dự kiến `tiktok_shop` |
| `external_product_id` | ID sản phẩm do TikTok/API provider trả về |
| `product_url`, `region` | Link và thị trường tương ứng |
| `rating_average`, `total_reviews` | Điểm và tổng số review từ provider |
| `latest_reviews` | Tối đa 5 review mới nhất; không cần lưu tên/định danh người đánh giá |
| `last_synced_at`, `sync_status` | Thời điểm và trạng thái lần sync thành công gần nhất |
| `sample_data`, `data_source` | Cờ truy xuất nguồn gốc; chỉ có trong dữ liệu học tập |

Review mẫu có dạng:

```json
{
  "review_id": "SAMPLE_REVIEW_01",
  "rating": 5,
  "content": "[DỮ LIỆU MẪU] Sản phẩm phù hợp với mô tả.",
  "created_at": { "$date": "2026-10-30T01:15:00Z" }
}
```

### Log đồng bộ mẫu

Collection `product_review_sync_logs` có một document tổng hợp với `status: "sample"` và thông điệp “chưa gọi TikHub API”. Khi triển khai thật, mỗi lần chạy (thành công hay thất bại) sẽ được ghi riêng; lỗi không xóa snapshot thành công trước đó.

## Xem và truy vấn trong Compass

1. Chọn database `web_affiliate_tiktok_practice`.
2. Chọn collection `product_rating_snapshots`.
3. Dùng Filter:

   ```json
   { "product_id": 900001, "sample_data": true }
   ```

4. Chọn `product_review_sync_logs` và lọc:

   ```json
   { "platform": "tiktok_shop", "status": "sample" }
   ```

5. Để xem đúng năm review mẫu trong Aggregations, chạy pipeline:

   ```json
   [
     { "$match": { "product_id": 900001 } },
     { "$unwind": "$latest_reviews" },
     {
       "$project": {
         "_id": 0,
         "review_id": "$latest_reviews.review_id",
         "rating": "$latest_reviews.rating",
         "content": "$latest_reviews.content",
         "created_at": "$latest_reviews.created_at"
       }
     },
     { "$sort": { "created_at": -1 } },
     { "$limit": 5 }
   ]
   ```

## TikHub: tài liệu đã kiểm tra và điều còn thiếu

Đã xem [TikHub OpenAPI](https://api.tikhub.io/openapi.json), [tài liệu README/xác thực](https://docs.tikhub.io/4592766m0), và [ví dụ TikTok Shop trong SDK](https://github.com/TikHub/TikHub-API-Python-SDK/blob/main/examples/tiktok_shop_web.py).

- Base URL tài liệu nêu: `https://api.tikhub.io`.
- Endpoint resolve link: `GET /api/v1/tiktok/shop/web/fetch_product_id_by_share_link`, với `share_link` và `region`; OpenAPI liệt kê `VN`.
- Endpoint lấy review: `GET /api/v1/tiktok/shop/web/fetch_product_reviews_v2`. Các tham số được mô tả gồm `product_id`, `page_start`, `sort_rule`, `filter_type`, `filter_value`, `region`.
- OpenAPI mô tả `sort_rule=2` là review mới nhất, `filter_type=1` và `filter_value=6` là tất cả đánh giá, và liệt kê `VN` trong region được hỗ trợ.
- Xác thực qua header `Authorization`; tài liệu hướng dẫn nhập token trực tiếp, không thêm `Bearer`.
- Tài liệu OpenAPI khai báo phần `data` của response là kiểu tổng quát, không đưa schema/example đầy đủ cho từng review. Cần API key hợp lệ và một link TikTok Shop Việt Nam thật để xác nhận response/runtime trước khi hoàn thiện mapping.
- Tài liệu cảnh báo request thành công có thể bị tính phí. Chưa thực hiện API call hoặc kiểm tra quyền, hạn mức, response thật.

Vì chưa có API key trong môi trường hiện tại, phần provider, API Laravel, giao diện đồng bộ và lưu review thật **chưa được triển khai**. Khi tiếp tục, cấu hình key trong `.env` của máy chủ; không commit và không gửi giá trị key qua chat. Ứng dụng phải báo rõ khi thiếu key, không thay bằng review mẫu.

## Quy tắc khi chuyển sang dữ liệu thật

- Dùng database ứng dụng `web_affiliate` cho dữ liệu thật; không copy các document tổng hợp từ database thực hành sang đó.
- Snapshot thật chỉ upsert sau khi API trả response hợp lệ và đã chuẩn hóa; giữ tối đa 5 review mới nhất.
- Mỗi lần thất bại chỉ thêm log thất bại. Không ghi đè hoặc xóa snapshot thành công cũ.
- Đánh giá do người dùng website viết vẫn là nguồn riêng, không gộp vào snapshot TikTok.
- `product_id` trong database thực hành không trỏ tới sản phẩm MySQL thật.
