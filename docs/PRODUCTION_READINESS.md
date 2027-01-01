# Production readiness checklist

## Đã xử lý trong mã nguồn

- Đăng ký công khai luôn tạo role `user`; không tự nâng tài khoản đăng ký đầu tiên thành admin.
- Admin đầu tiên được khởi tạo bằng lệnh CLI `php artisan admin:bootstrap email@example.com`; lệnh chỉ chạy khi hệ thống chưa có admin và ghi sự kiện vào Laravel log.
- Bài viết do tài khoản có gói Pro/Plus còn hạn đăng trực tiếp ở trạng thái công khai; admin vẫn có thể gỡ bài nếu vi phạm.
- Đã có trang chọn gói, tạo đơn VietQR theo snapshot tài khoản nhận tiền, gửi mã giao dịch, duyệt/từ chối thủ công, kiểm soát quota và ghi nhận refund.
- Nhập/cập nhật sản phẩm bằng JSON, CSV, XLSX công khai ngay `approved`, `status = 1`; bài viết import mới/cập nhật về `pending`, `status = 0` để admin duyệt.
- Cập nhật bài viết import cũng tính lại số bài đã duyệt sử dụng các sản phẩm liên quan.
- Kiểm thử được cấu hình SQLite in-memory để tránh sửa database MySQL ứng dụng.

## Việc cần hoàn thành trước khi chạy production

1. Xác nhận backup có thể khôi phục; kiểm tra trạng thái các migration tracking/outbox trước khi chạy bất kỳ migration nào trên MySQL thật.
2. Cấu hình `QUEUE_CONNECTION=database`, chạy worker liên tục và gọi `php artisan schedule:run` theo lịch mỗi phút bằng Windows Task Scheduler.
3. Chỉ cung cấp credentials API sàn qua secret manager hoặc `.env` an toàn; không bật Provider chỉ bằng cách điền token.
4. Triển khai và kiểm thử Provider bằng API chính thức, quyền phù hợp, chữ ký/OAuth, timeout và giới hạn tốc độ.
5. Kiểm tra kết nối MongoDB, indexes và luồng retry outbox trên môi trường tích hợp.
6. Cấu hình HTTPS, `APP_DEBUG=false`, backup MySQL/MongoDB và quy trình phục hồi.
7. Kiểm thử quyền admin, role `content_creator`, quyền VIP/Pro/Plus, quyền sửa/xóa comment/review, upload/import và kiểm thử tải với dữ liệu gần thực tế.
8. Sau khi xác nhận backup, triển khai các migration thanh toán; cấu hình đúng BIN/mã ngân hàng, số tài khoản và tên chủ tài khoản nhận tiền trong `/admin/payment-settings`; kiểm tra QR thực tế và đối soát thử một khoản chuyển nhỏ.
9. Huấn luyện admin đối chiếu tiền vào đúng tài khoản và đúng số tiền trước khi duyệt; mã tham chiếu do người dùng nhập không đủ để xác nhận thanh toán.
10. VietQR chỉ dùng để dựng QR; kiểm tra chính sách/khả dụng endpoint ảnh bên ngoài và chuẩn bị phương án vận hành nếu endpoint lỗi.
11. Refund/chargeback phải được xử lý ngoài ứng dụng trước khi admin ghi nhận; chưa tích hợp API ngân hàng để hoàn tiền.

## Giới hạn chưa được giải quyết tự động

- Chưa có API Provider chính thức hoạt động cho Shopee, Lazada hoặc TikTok Shop; không thể đồng bộ giá thật.
- Chưa xác nhận tình trạng migration và dữ liệu hiện có trên MySQL production.
- RPO/RTO, mục tiêu tải, chính sách lưu dữ liệu và thời hạn giữ log cần chủ dự án quyết định.
- Không có webhook/API ngân hàng để xác nhận tiền tự động; việc duyệt dựa trên đối soát thủ công của admin. Không bật nhận đơn production trước khi kiểm tra migration, backup và cấu hình tài khoản nhận tiền.
