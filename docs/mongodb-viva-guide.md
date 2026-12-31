# Tài liệu vấn đáp: Laravel + MySQL + MongoDB

Tài liệu bám theo phần MongoDB đã tích hợp trong project Web Affiliate. Bộ lệnh để chạy trực tiếp trên MongoDB Shell/Compass nằm trong [mongodb-practice.md](./mongodb-practice.md); dữ liệu thực hành được tạo bởi [practice-seed.js](../database/mongodb/practice-seed.js).

## 1. Kiến trúc hệ thống

Project dùng hai cơ sở dữ liệu nhưng không thay MySQL bằng MongoDB:

```text
Trình duyệt
  └─ Laravel 9
      ├─ Eloquent / MySQL connection mặc định
      │   ├─ users, products, articles, categories, ...
      │   └─ dữ liệu nghiệp vụ và quan hệ cần tính toàn vẹn
      └─ MongoDB\Client (PHP library chính thức)
          ├─ reviews
          ├─ comments
          └─ user_activities
```

Laravel điều phối cả hai nơi lưu trữ. `DB_CONNECTION` vẫn là `mysql` trong [config/database.php](../config/database.php); MongoDB được cấu hình riêng trong [config/mongodb.php](../config/mongodb.php) và `MongoDB\Client` được đăng ký dạng singleton ở [AppServiceProvider.php](../app/Providers/AppServiceProvider.php). Cấu hình mẫu trong [.env.example](../.env.example) chỉ dùng URI local, không chứa username/password:

```dotenv
DB_CONNECTION=mysql
MONGODB_URI=mongodb://127.0.0.1:27017
MONGODB_DATABASE=web_affiliate
```

Trên production, đặt URI có credential trong secret/environment của máy chủ; không commit giá trị thật. Client được tạo khi Laravel cần dùng, còn MySQL không bị đổi default connection.

### Các lớp chính

| Thành phần | Vai trò trong project |
|---|---|
| `MongoDocument` | Chọn collection, insert/find/update/delete, phân trang, aggregate và chuyển ObjectId/BSON Date về dạng dùng được trong PHP |
| `Review` | Collection `reviews`, lọc theo `product_id`, tính trung bình bằng `$match` + `$group` |
| `MongoComment` | Collection `comments`, lọc theo `post_id` |
| `UserActivity` | Collection `user_activities`, ghi activity, lọc theo `user_id`, thống kê theo loại |
| `ProductReviewController` | Trang chi tiết sản phẩm, CRUD review và ghi hoạt động xem sản phẩm |
| `MongoCommentController` | Lấy bình luận cho bài viết, CRUD bình luận và ghi hoạt động xem bài viết |
| `MongoAdminController` | Danh sách quản trị và thống kê review/comment/activity |

Mã nguồn: [MongoDocument.php](../app/Models/Mongo/MongoDocument.php), [Review.php](../app/Models/Mongo/Review.php), [MongoComment.php](../app/Models/Mongo/MongoComment.php), [UserActivity.php](../app/Models/Mongo/UserActivity.php), [ProductReviewController.php](../app/Http/Controllers/ProductReviewController.php), [MongoCommentController.php](../app/Http/Controllers/MongoCommentController.php), [MongoAdminController.php](../app/Http/Controllers/MongoAdminController.php).

### Luồng ví dụ

1. `GET /product/{product}` dùng route model binding đọc sản phẩm từ MySQL; review và điểm trung bình được đọc từ MongoDB.
2. `POST /product/{product}/reviews` yêu cầu đăng nhập, kiểm tra sản phẩm đã công khai, validate rating `1–5`/content rồi ghi `product_id` và `user_id` tương ứng vào MongoDB.
3. `GET /article/{article}/comments` trả HTML bình luận từ MongoDB qua endpoint AJAX riêng. Nếu tải bình luận lỗi, giao diện bài viết vẫn tồn tại và hiển thị thông báo lỗi.
4. Khi người dùng đã đăng nhập xem sản phẩm/bình luận bài viết, app ghi activity `product_view`/`post_view`.
5. Các trang quản lý MongoDB nằm dưới middleware `auth` + `admin`.

Route được định nghĩa trong [web.php](../routes/web.php); giao diện chi tiết sản phẩm ở [show.blade.php](../resources/views/product/show.blade.php).

## 2. Vì sao dùng đồng thời MySQL và MongoDB?

- **MySQL vẫn là nguồn dữ liệu chuẩn** cho user, product, article, category và dữ liệu nghiệp vụ đang có. Những dữ liệu này có quan hệ rõ, cần constraint/transaction và đang được Eloquent sử dụng.
- **MongoDB bổ sung cho dữ liệu document** như nội dung review/comment có thể mở rộng, hoặc event activity phát sinh liên tục. Document gom các trường thường được đọc cùng nhau và không cần migration schema MySQL cho mỗi trường mở rộng.
- App giữ liên kết logic bằng các số ID MySQL (`user_id`, `product_id`, `post_id`), rồi truy vấn MySQL khi cần tên user/sản phẩm/bài viết.
- Đây không phải chia đôi dữ liệu tùy ý: mỗi loại dữ liệu có một nơi sở hữu rõ ràng. MongoDB không thay chức năng/quan hệ MySQL hiện tại.

**Đánh đổi cần nêu khi vấn đáp:** MongoDB không thể tạo foreign key tới MySQL; không có một transaction nguyên tử bao trùm đồng thời hai hệ. Nếu ghi thành công ở DB này nhưng lỗi ở DB kia, app cần retry/đối soát hoặc thiết kế outbox/saga khi nghiệp vụ cần tính nhất quán cao. Việc xóa user/product/article khỏi MySQL cũng cần chính sách xử lý document Mongo tham chiếu ID cũ.

## 3. Vì sao chọn `reviews`, `comments`, `user_activities`?

### `reviews`

Một review gắn với một sản phẩm và người dùng, gồm rating, nội dung, timestamps. Project lọc theo `product_id`, hiển thị danh sách và dùng aggregation tính điểm trung bình. `product_id`/`user_id` là ID số từ MySQL.

Ví dụ document:

```javascript
{
  _id: ObjectId("..."),
  product_id: 101,
  user_id: 7,
  rating: 5,
  content: "Chất lượng tốt, đúng mô tả.",
  created_at: ISODate("2026-04-01T09:00:00Z"),
  updated_at: ISODate("2026-04-01T09:00:00Z")
}
```

**Không nhầm với `marketplace_reviews` trong MySQL:** bảng đó lưu review được đồng bộ từ marketplace, có `marketplace_offer_id`, `external_review_id`, `source_payload`, `synced_at`. Mongo collection `reviews` là đánh giá do người dùng của website gửi; hai nguồn dữ liệu chưa bị gộp hoặc di chuyển.

### `comments`

Document lưu `post_id`, `user_id`, `content` và timestamps. Phần Mongo mới dùng cho bình luận bài viết trong luồng tích hợp.

**Không nhầm với bảng MySQL `comments`:** bảng MySQL hiện có cấu trúc polymorphic (`commentable_type`, `commentable_id`), hỗ trợ `name/email` và `status`. Bảng cũ vẫn được giữ nguyên; Mongo `comments` là collection riêng và không tự động đồng bộ hay thay thế bảng đó.

### `user_activities`

Mỗi document là một sự kiện đã xảy ra, ví dụ:

```javascript
{
  _id: ObjectId("..."),
  user_id: 7,
  activity: "product_view",
  product_id: 101,
  created_at: ISODate("2026-04-01T09:00:00Z")
}
```

Một hoạt động có thể chỉ có `product_id` hoặc chỉ có `post_id`; các trường không liên quan được bỏ qua. Activity thường append-only, truy vấn theo user/thời gian và thống kê theo loại. Vì là sự kiện, model không thêm `updated_at`.

## 4. Collection và Document là gì?

- **Collection** gần giống bảng ở mức khái niệm: chứa nhóm document cùng mục đích, ví dụ collection `reviews`.
- **Document** là một bản ghi BSON gồm các cặp key/value; document có thể chứa object/array lồng nhau và các document trong cùng collection không bắt buộc mọi field giống hệt nhau.
- **BSON** là dạng lưu trữ nhị phân của JSON, hỗ trợ thêm các kiểu như `ObjectId` và Date.
- MongoDB tự tạo `_id` nếu không truyền; trong ứng dụng, `_id` là `ObjectId` Mongo, còn `user_id`/`product_id`/`post_id` là số ID MySQL. Hai loại ID có mục đích khác nhau.
- Collection thường được tạo khi có lần ghi đầu tiên; MongoDB không yêu cầu migration schema cứng như các bảng MySQL. App vẫn validate dữ liệu ở Laravel để giữ shape và quy tắc nghiệp vụ.

## 5. CRUD trong project

CRUD thực tế được bao bọc trong [MongoDocument.php](../app/Models/Mongo/MongoDocument.php), không dùng Eloquent cho Mongo:

| Thao tác | Ví dụ trong code |
|---|---|
| Create | `$reviews->insert([...])` trong `ProductReviewController::store()` |
| Read | `findById()`, `forProduct()`, `forPost()`, `forUser()` |
| Update | `updateById($id, ['content' => ...])`; model đóng gói các field thành `$set` |
| Delete | `deleteById($id)` |
| List/page | `find()` + sort `created_at: -1`, `skip`, `limit`, `countDocuments()` |

Trước khi update/delete, controller lấy document, trả 404 nếu không tồn tại và chỉ cho admin hoặc chủ sở hữu document thao tác. Form yêu cầu đăng nhập; request được validate ở Laravel trước khi ghi.

Ví dụ tính điểm trung bình trong `Review::averageForProduct()`:

```php
[
    ['$match' => ['product_id' => $productId]],
    ['$group' => [
        '_id' => null,
        'average_rating' => ['$avg' => '$rating'],
        'total' => ['$sum' => 1],
    ]],
]
```

`MongoDocument` giới hạn page size tối đa 100, kiểm tra chuỗi ID có đúng 24 ký tự hex trước khi tạo `ObjectId`, và chuyển BSON Date/ObjectId về kiểu PHP/string khi trả dữ liệu cho view.

## 6. Query operators

Các lệnh sau chạy trên database thực hành và dùng đúng tên field của project:

```javascript
db.reviews.find({ rating: { $gt: 3 } })             // điểm trên 3
db.reviews.find({ rating: { $gte: 4 } })             // điểm từ 4
db.reviews.find({ rating: { $lt: 4 } })              // điểm dưới 4
db.reviews.find({ rating: { $lte: 3 } })             // điểm tối đa 3
db.reviews.find({ rating: { $eq: 5 } })              // đúng bằng 5
db.reviews.find({ rating: { $ne: 5 } })              // khác 5
db.reviews.find({ product_id: { $in: [101, 103] } }) // một trong các sản phẩm
db.reviews.find({ product_id: { $nin: [101, 102] } })// không thuộc danh sách
db.reviews.find({ $and: [{ product_id: 101 }, { rating: { $gte: 4 } }] })
db.reviews.find({ $or: [{ rating: 5 }, { rating: { $lte: 2 } }] })
db.reviews.find({ content: { $regex: "đẹp", $options: "i" } })
```

`$gt/$gte/$lt/$lte/$eq/$ne` so sánh giá trị; `$in/$nin` kiểm tra thuộc/không thuộc tập; `$and/$or` kết hợp điều kiện; `$regex` tìm chuỗi. Xem [mongodb-practice.md](./mongodb-practice.md) để có kết quả mẫu và bài tập riêng cho từng toán tử.

## 7. Aggregation pipeline

Pipeline truyền kết quả qua từng stage:

```javascript
db.reviews.aggregate([
  { $match: { product_id: 101 } },
  { $group: { _id: "$product_id", average: { $avg: "$rating" }, total: { $sum: 1 } } },
  { $project: { _id: 0, product_id: "$_id", average: 1, total: 1 } },
  { $sort: { average: -1 } },
  { $limit: 10 }
])
```

| Stage | Vai trò | Ví dụ từ project |
|---|---|---|
| `$match` | Lọc document | Chọn review theo `product_id` hoặc activity theo `user_id` |
| `$group` | Nhóm và tính toán | `$avg` rating, `$sum: 1` đếm review/loại activity |
| `$project` | Chọn/đổi/tính field đầu ra | Chỉ trả `product_id`, rating, count |
| `$sort` | Sắp xếp | Review mới nhất hoặc activity phổ biến trước |
| `$limit` | Giới hạn kết quả | Top 10 review/hoạt động |
| `$skip` | Bỏ qua kết quả | Phân trang |
| `$count` | Đếm document qua pipeline | Đếm review của một sản phẩm |
| `$unwind` | Tách phần tử mảng | Thực hành với `helpful_user_ids` mở rộng trong seed |
| `$lookup` | Nối collection MongoDB với nhau | Nối `reviews.product_id` với `user_activities.product_id` |

`$lookup` không truy cập MySQL. Với dữ liệu người dùng/sản phẩm thật, app lấy ID trong Mongo rồi truy vấn bảng MySQL tương ứng.

## 8. Index trong MongoDB

Index là cấu trúc phụ giúp MongoDB tìm/sắp xếp document nhanh hơn mà không phải quét toàn collection. Mỗi collection có index `_id` mặc định; code hiện tại chưa tự tạo secondary index.

Các index hợp lý để thử cho truy vấn lọc/sắp xếp và phép lookup trong workbook:

```javascript
db.reviews.createIndex({ product_id: 1, created_at: -1 })
db.comments.createIndex({ post_id: 1, created_at: -1 })
db.user_activities.createIndex({ user_id: 1, created_at: -1 })
db.user_activities.createIndex({ product_id: 1 })
```

Index compound đặt field lọc trước (`product_id`, `post_id`, `user_id`) rồi đến field sort (`created_at`). Kiểm tra kế hoạch truy vấn bằng:

```javascript
db.reviews.find({ product_id: 101 }).sort({ created_at: -1 }).explain("executionStats")
```

Đọc `winningPlan` và `totalDocsExamined`/`totalKeysExamined` để xem query dùng index chưa. Index tốn dung lượng và làm insert/update chậm hơn đôi chút vì phải cập nhật thêm cấu trúc index; không nên tạo mọi index có thể nghĩ ra. Các câu lệnh trên chỉ là gợi ý học tập, chưa được chạy tự động trên database ứng dụng.

## 9. So sánh MySQL và MongoDB trong project

| Tiêu chí | MySQL trong project | MongoDB trong project |
|---|---|---|
| Mô hình | Bảng, hàng, schema và quan hệ | Collection, BSON document |
| Dữ liệu | User, product, article, danh mục và nghiệp vụ cốt lõi | Review website, bình luận Mongo, user activity |
| Liên kết | Foreign key/quan hệ Eloquent ở cùng DB | ID số tham chiếu logic; không có FK sang MySQL |
| Schema | Thay đổi qua Laravel migrations | Field linh hoạt; app vẫn validate |
| Truy vấn | Eloquent/SQL | PHP MongoDB Library hoặc `mongosh` |
| Thống kê ví dụ | Báo cáo quan hệ trong SQL | Aggregation tính trung bình review/nhóm activity |
| Transaction | Có transaction trong một MySQL connection | Có transaction Mongo tùy topology; không tạo transaction nguyên tử xuyên MySQL + Mongo |

Đây không phải lựa chọn “SQL cũ, NoSQL mới tốt hơn”. Nếu dữ liệu cần quan hệ chặt và transaction MySQL, tiếp tục lưu MySQL; Mongo phù hợp phần document/event có cách đọc/ghi riêng.

## 10. Câu hỏi giảng viên có thể hỏi

### 1. Vì sao project không chuyển toàn bộ sang MongoDB?

MySQL đang quản lý dữ liệu cốt lõi có quan hệ và các chức năng hiện hữu. Chuyển tất cả sẽ phải thay schema, truy vấn và luồng nghiệp vụ nhưng không đem lại lợi ích tương xứng; yêu cầu là bổ sung MongoDB, không viết lại hệ thống.

### 2. Tại sao không lưu review/comment/activity hết trong MySQL?

Có thể lưu trong SQL, nhưng tích hợp này dùng Mongo để thực hành document và aggregation cho dữ liệu review/comment/event. Mỗi store có phạm vi rõ; các bảng MySQL cũ vẫn được giữ.

### 3. Collection `comments` Mongo có ghi đè bảng `comments` MySQL không?

Không. Một bên là collection trong database Mongo, một bên là bảng SQL. Bảng SQL hiện lưu comment polymorphic, có trạng thái duyệt và hỗ trợ khách; collection Mongo của tính năng mới lưu `post_id`, `user_id`, nội dung và timestamps. Không có đồng bộ tự động giữa hai nơi.

### 4. `ObjectId` khác `product_id` như thế nào?

`_id`/`ObjectId` nhận diện duy nhất document MongoDB. `product_id` là ID số của bản ghi Product trong MySQL để app tìm lại sản phẩm. `user_id` và `post_id` cũng là tham chiếu logic tương tự.

### 5. MongoDB có bảo đảm `user_id` tồn tại trong MySQL không?

Không. Không có foreign key xuyên hệ quản trị. Controller lấy ID từ user/product/article đã được xác thực và route-bound; nếu một bản ghi MySQL bị xóa, document Mongo có thể còn orphan và cần chính sách dọn/ẩn.

### 6. Vì sao chọn package `mongodb/mongodb`?

Project đang dùng Laravel 9.52.21 và PHP 8.0.30. `mongodb/mongodb` 1.20.0 là PHP library chính thức, dùng với extension `ext-mongodb` 1.20.1; đã chọn theo tương thích thực tế thay vì giả định một package Eloquent integration tương thích. Tại thời điểm tích hợp, không chọn `jenssegers/mongodb` vì package bị đánh dấu abandoned. Cách dùng library trực tiếp giữ Mongo client tách khỏi `DatabaseManager` và MySQL default connection.

### 7. Vì sao `MongoDocument` không kế thừa Eloquent `Model`?

Package được chọn là MongoDB PHP Library trực tiếp, không cung cấp Eloquent model/connection mapping. `MongoDocument` đóng gói CRUD/serialization cần dùng, còn Eloquent tiếp tục hoạt động với MySQL.

### 8. Vì sao `created_at` là BSON Date thay vì chuỗi?

BSON Date lưu timestamp có kiểu dữ liệu, hỗ trợ sort/range query/aggregation đúng kiểu. `MongoDocument` ghi `UTCDateTime` và đổi về PHP `DateTime` khi trả về cho view.

### 9. Rating được kiểm tra ở đâu?

`ProductReviewController::store()` và `update()` validate integer trong khoảng 1–5; nội dung bắt buộc, tối đa 2000 ký tự. MongoDB không tự áp dụng validation đó nếu có người ghi ngoài ứng dụng, nên mọi writer cần tuân theo quy tắc hoặc bổ sung schema validation phía DB.

### 10. Người dùng có thể sửa review của người khác không?

Không theo route hiện tại. Controller lấy document theo `_id`, trả 404 nếu không tồn tại, sau đó chỉ cho phép chủ sở hữu hoặc admin update/delete. Các thao tác ghi cũng yêu cầu đăng nhập.

### 11. `$match` và `$group` trong tính điểm trung bình làm gì?

`$match` chỉ giữ review của sản phẩm cần tính; `$group` gom các document thành một nhóm, dùng `$avg` trên `rating` và `$sum: 1` đếm số review. Nếu không có review, model trả trung bình `0.0`, count `0`.

### 12. Có thể `$lookup` `reviews` với bảng `products` trong MySQL không?

Không. `$lookup` kết hợp collection trong MongoDB. Laravel đọc `product_id` từ Mongo rồi truy vấn Product bằng Eloquent; admin pages cũng batch-load các user/product/article có ID tương ứng.

### 13. Khi nào nên tạo index?

Khi có truy vấn lặp lại theo `product_id`, `post_id`, `user_id` và sort `created_at`, index compound có thể tránh collection scan. Đo bằng `explain("executionStats")`; cân nhắc chi phí dung lượng và ghi. Project hiện mới có index `_id` mặc định, các secondary index trong tài liệu là gợi ý chưa áp dụng.

### 14. Điều gì xảy ra nếu ghi MySQL thành công nhưng ghi Mongo thất bại?

Hai DB không dùng chung transaction trong code hiện tại. Với nghiệp vụ review/comment, lỗi Mongo cần được báo cho request và xử lý retry phù hợp; nếu tương lai có luồng bắt buộc hai nơi cùng thành công, cân nhắc outbox/saga và job retry/đối soát thay vì giả định atomic transaction.

### 15. Làm sao kiểm tra MongoDB mà không làm đổi MySQL?

Ping Mongo riêng và đọc migration status MySQL:

```php
// Trong Laravel Tinker
app(\MongoDB\Client::class)
    ->selectDatabase(config('mongodb.database'))
    ->command(['ping' => 1])
    ->toArray();
```

Kết quả ping thành công chứa `ok: 1`. Để kiểm tra MySQL có thể chạy `php artisan migrate:status`; lệnh này đọc trạng thái migration, không tự chạy migration.

### 16. Dữ liệu mẫu trong workbook có phải dữ liệu production không?

Không. Seed dùng database riêng `web_affiliate_mongodb_practice`, không dùng database Laravel `web_affiliate`; các ID số chỉ minh họa và không đảm bảo có bản ghi khớp trong MySQL. Script không xóa collection/database hiện có.

## 11. Các lệnh kiểm tra project

Chạy tại thư mục gốc project:

```powershell
php artisan --version
php artisan route:list --path=mongo
php artisan route:list --path=product
php artisan migrate:status
php artisan test --filter=ExampleTest
```

Route Mongo mới gồm route quản trị review/comment/activity và route update/delete; route store review/bình luận nằm dưới đường dẫn product/article tương ứng. Không chạy `migrate:fresh` trên database đang dùng để kiểm tra phần tích hợp này.
