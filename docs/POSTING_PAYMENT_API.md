# API gói đăng bài và thanh toán VietQR

## Quy ước

- Base path: `/api`
- JSON UTF-8; tiền tệ `VND`, số tiền là số nguyên.
- Danh sách gói công khai; trạng thái quyền, tạo đơn, gửi mã giao dịch và xem đơn yêu cầu Laravel Sanctum.
- Giá, hạn gói và quota luôn được lấy từ dữ liệu phía máy chủ. Client không được gửi giá hay quyền lợi để quyết định số tiền.
- VietQR chỉ tạo mã QR để chuyển khoản. Ứng dụng không nhận webhook ngân hàng, không tự xác nhận tiền và không cấp quyền theo redirect, ảnh chụp hay mã giao dịch do người dùng khai.
- Gói hiện tại: Free `0 VND` (không có quyền đăng bài), Pro `299000 VND` / 30 ngày / 90 bài, Plus `3200000 VND` / 1 năm / không giới hạn.

## Endpoint

### `GET /api/posting-plans`

Không yêu cầu đăng nhập. Trả danh sách gói đang hoạt động:

```json
{
  "data": [
    {
      "code": "pro",
      "name": "Pro",
      "price_vnd": 299000,
      "duration_unit": "days",
      "duration_value": 30,
      "post_limit": 90
    }
  ]
}
```

### `GET /api/posting-subscription`

Yêu cầu: `Authorization: Bearer <Sanctum token>`.

Trả gói và subscription đang có, subscription kế tiếp nếu có, số bài đã dùng/còn lại, giới hạn và `can_publish`. Gói không giới hạn có `post_limit` và `remaining_posts` bằng `null`, `unlimited` bằng `true`.

### `POST /api/payments/vietqr/orders`

Yêu cầu: Sanctum.

Header tùy chọn `Idempotency-Key` (tối đa 80 ký tự). Dùng lại key cho cùng gói trả về đơn trước đó; dùng key đó với gói khác trả lỗi validation. Nếu đã có đơn chờ của cùng gói, hệ thống trả lại đơn đó.

Request:

```json
{
  "plan_code": "pro"
}
```

Response `201 Created` cho đơn mới hoặc `200 OK` cho đơn có sẵn:

```json
{
  "data": {
    "order_id": "uuid",
    "status": "pending",
    "amount_vnd": 299000,
    "currency": "VND",
    "transfer_description": "uuid",
    "qr_image_url": "https://img.vietqr.io/...",
    "bank_account": {
      "bank_bin": "970xxx",
      "account_number": "123456789",
      "account_name": "TEN CHU TAI KHOAN"
    },
    "transfer_reference": null
  }
}
```

QR và thông tin ngân hàng dùng snapshot lưu trên đơn. Gói Free không thể checkout. Nếu admin chưa cấu hình tài khoản nhận tiền đang hoạt động, API trả `503`.

### `POST /api/payments/{order_id}/submit-transfer`

Yêu cầu: Sanctum; chỉ chủ đơn được gửi thông tin chuyển khoản.

```json
{
  "transfer_reference": "Ma giao dich hien tren ung dung ngan hang",
  "transfer_confirmed": true
}
```

Response `200 OK` đổi trạng thái từ `pending` sang `awaiting_review`:

```json
{
  "data": {
    "order_id": "uuid",
    "status": "awaiting_review",
    "transfer_submitted_at": "2026-01-01T12:00:00+07:00"
  }
}
```

Mã giao dịch do người dùng nhập chỉ hỗ trợ đối chiếu, không phải bằng chứng hệ thống đã nhận tiền. Không thể gửi lại khi đơn không còn ở trạng thái `pending`.

### `GET /api/payments/{order_id}`

Yêu cầu: Sanctum. Người dùng chỉ xem được đơn thuộc tài khoản của mình; đơn của người khác trả `404`.

Trả thông tin gói, số tiền, trạng thái, mã giao dịch người dùng đã gửi, ghi chú duyệt và thời điểm tạo/gửi/duyệt. Trạng thái gồm `pending`, `awaiting_review`, `paid`, `rejected`, `refunded`.

## Quy trình duyệt thủ công

1. Người dùng tạo đơn và chuyển khoản đúng số tiền, đúng tài khoản nhận và nội dung mã đơn được hiển thị trong QR.
2. Người dùng gửi mã giao dịch để chuyển đơn sang `awaiting_review`.
3. Admin đối chiếu giao dịch trong tài khoản ngân hàng, rồi duyệt hoặc từ chối trong trang quản trị. Chỉ duyệt sau khi xác nhận tiền đã vào đúng tài khoản và đúng số tiền.
4. Chỉ thao tác duyệt hợp lệ mới đánh dấu đơn `paid` và cấp subscription. Nếu admin từ chối, đơn thành `rejected` và không cấp quyền.
5. Hoàn tiền phải được xử lý ngoài ứng dụng trước; admin ghi nhận sau đó để chuyển đơn sang `refunded` và thu hồi quyền subscription. Bài đã đăng không bị xóa.

Tài khoản nhận tiền được admin cấu hình tại trang web `/admin/payment-settings`; danh sách chờ duyệt ở `/admin/payment-orders`. Đây là các route giao diện web, không phải endpoint API công khai.

## Mã lỗi chính

| HTTP | Trường hợp |
|---|---|
| 401 | Thiếu hoặc sai Sanctum token |
| 404 | Không tìm thấy đơn hoặc đơn không thuộc người dùng |
| 422 | Thiếu/sai dữ liệu, gói không hợp lệ hoặc đơn không ở trạng thái cho phép |
| 503 | Chưa cấu hình tài khoản nhận tiền đang hoạt động |

## Giới hạn tích hợp

Không có xác nhận tự động qua ngân hàng; admin phải đối chiếu sao kê. Ảnh QR được tạo bởi endpoint VietQR bên ngoài nên phụ thuộc khả dụng/chính sách của nhà cung cấp. Ứng dụng không lưu ảnh biên lai, không gọi API chuyển tiền/hoàn tiền và không xác minh mã giao dịch ngân hàng tự động.
