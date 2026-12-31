# Thực hành MongoDB cho Web Affiliate

Tài liệu này dùng với [practice-seed.js](../database/mongodb/practice-seed.js). Script tạo dữ liệu trong database riêng `web_affiliate_mongodb_practice`; nó không ghi vào database Laravel `web_affiliate`, không sửa MySQL và không xóa dữ liệu đang có. Các ID số trong bộ dữ liệu là ID minh họa, không đảm bảo tương ứng với bản ghi đang có trong MySQL.

## 1. Nạp dữ liệu mẫu

Yêu cầu MongoDB Server đang chạy ở máy local và đã cài `mongosh`.

Trong Windows PowerShell, mở shell:

```powershell
mongosh "mongodb://127.0.0.1:27017"
```

Tại dấu nhắc `mongosh`, chạy:

```javascript
load("C:\\xampp\\htdocs\\WebAff\\database\\mongodb\\practice-seed.js")
use web_affiliate_mongodb_practice
db.reviews.countDocuments()
db.comments.countDocuments()
db.user_activities.countDocuments()
```

Kết quả lần đầu lần lượt là `6`, `6`, `8`. Script chỉ thêm dữ liệu vào collection đang rỗng; nếu collection đã có document, script báo bỏ qua thay vì ghi đè hoặc xóa dữ liệu.

Trong MongoDB Compass, kết nối `mongodb://127.0.0.1:27017`, mở MongoDB Shell, chạy lệnh `load(...)` ở trên rồi chọn database `web_affiliate_mongodb_practice`. Nếu shell tích hợp không cho phép `load`, mở `practice-seed.js`, sao chép nội dung và dán vào shell. Các collection sẽ xuất hiện sau lần ghi đầu tiên.

Các ví dụ độc lập và kết quả mẫu giả định database vừa được seed. Không chạy tuần tự tất cả lệnh ghi/xóa rồi mới so sánh kết quả truy vấn; hãy thực hành Query và Aggregation trước, sau đó mới chạy update/delete. Các lệnh ghi có thể làm thay đổi bộ dữ liệu, còn seed không xóa hoặc nạp trùng document. Muốn có bộ dữ liệu sạch khác, đổi tên database thực hành trong script sang một tên riêng mới.

### Cấu trúc mẫu

| Collection | Liên kết logic | Document mẫu |
|---|---|---|
| `reviews` | `product_id`, `user_id` | Đánh giá sản phẩm, điểm 1–5 và nội dung |
| `comments` | `post_id`, `user_id` | Bình luận bài viết |
| `user_activities` | `user_id`, `product_id` hoặc `post_id` | Lịch sử xem sản phẩm/bài viết, tạo đánh giá/bình luận |

`created_at` và `updated_at` là BSON Date. Một review trong bộ dữ liệu có thêm `helpful_user_ids` để luyện mảng, `$push`, `$pull` và `$unwind`; đây là trường mở rộng chỉ dành cho bài thực hành, Laravel hiện chưa ghi trường này.

## 2. CRUD

Các kết quả dưới đây giả định vừa nạp bộ dữ liệu mẫu. `insertOne()` và `insertMany()` trả về đối tượng kết quả có `acknowledged` và ID được tạo; thao tác update/delete trả về số document khớp/thay đổi/xóa.

### `insertOne()`

```javascript
db.reviews.insertOne({
  product_id: 104,
  user_id: 5,
  rating: 5,
  content: "Mẫu thử mới, chất lượng tốt.",
  created_at: new Date(),
  updated_at: new Date()
})
```

**Tác dụng:** thêm một review cho sản phẩm 104. MongoDB tự tạo `_id` dạng `ObjectId`.

**Kết quả:** `acknowledged: true` và `insertedId` là ID document vừa thêm. Kiểm tra bằng `db.reviews.findOne({ product_id: 104, user_id: 5 })`.

**Bài tập:** thêm một review điểm 3 cho `product_id: 105`, sau đó tìm lại bằng `findOne()`.

### `insertMany()`

```javascript
db.comments.insertMany([
  {
    post_id: 204,
    user_id: 5,
    content: "Bài viết có phần so sánh rất hữu ích.",
    created_at: new Date(),
    updated_at: new Date()
  },
  {
    post_id: 204,
    user_id: 6,
    content: "Mong có thêm lựa chọn trong tầm giá thấp hơn.",
    created_at: new Date(),
    updated_at: new Date()
  }
])
```

**Tác dụng:** thêm nhiều bình luận trong một lần gửi.

**Kết quả:** `acknowledged: true` cùng `insertedIds` ánh xạ vị trí trong mảng đầu vào sang `_id` mới.

**Bài tập:** thêm hai hoạt động cho user 5: một `product_view` có `product_id`, một `post_view` có `post_id`. Không gán cả `product_id` và `post_id` nếu hoạt động chỉ liên quan một loại đối tượng.

### `find()`

```javascript
db.reviews.find({ product_id: 101 }).sort({ created_at: -1 }).toArray()
```

**Tác dụng:** tìm toàn bộ đánh giá của sản phẩm 101, sắp xếp mới nhất trước. `find()` trả cursor; `.toArray()` hiển thị kết quả thành mảng trong shell.

**Kết quả:** một mảng gồm 3 document review, mỗi document có `_id`, `product_id`, `user_id`, `rating`, `content` và timestamps.

**Bài tập:** tìm tất cả bình luận của `post_id: 201` và sắp xếp theo `created_at` tăng dần.

### `findOne()`

```javascript
db.reviews.findOne({ product_id: 102, user_id: 2 })
```

**Tác dụng:** trả về document đầu tiên khớp điều kiện; phù hợp khi cần một bản ghi cụ thể.

**Kết quả:** một object review có điểm 2; nếu không có kết quả thì trả `null`.

**Bài tập:** tìm hoạt động `product_view` của `user_id: 1` liên quan sản phẩm 101.

### `updateOne()`

```javascript
db.reviews.updateOne(
  { product_id: 101, user_id: 2 },
  { $set: { content: "Đã cập nhật: giá hợp lý, chất lượng tốt.", updated_at: new Date() } }
)
```

**Tác dụng:** cập nhật document đầu tiên khớp bộ lọc; `$set` chỉ thay các trường được nêu.

**Kết quả:** `matchedCount: 1`, `modifiedCount: 1` nếu nội dung thực sự đổi. Nếu giá trị mới giống giá trị cũ, `modifiedCount` có thể là `0`.

**Bài tập:** sửa nội dung bình luận của user 4 trong bài viết 202 và cập nhật `updated_at`.

### `updateMany()`

```javascript
db.reviews.updateMany(
  { product_id: 101 },
  { $set: { updated_at: new Date() } }
)
```

**Tác dụng:** cập nhật mọi document khớp bộ lọc. Bộ lọc ở đây khớp 3 review.

**Kết quả:** `matchedCount: 3`; `modifiedCount` tối đa là `3` nếu thời gian mới khác giá trị đang lưu.

**Bài tập:** đặt lại `updated_at` cho tất cả bình luận thuộc bài viết 201 rồi kiểm tra bằng `find()`.

### `deleteOne()`

```javascript
db.reviews.deleteOne({ product_id: 103, user_id: 4 })
```

**Tác dụng:** xóa document đầu tiên khớp. Trong dữ liệu mẫu chỉ có một review như vậy.

**Kết quả:** `acknowledged: true`, `deletedCount: 1`. Nếu chạy lần hai, `deletedCount` là `0`.

**Bài tập:** xóa một hoạt động `product_view` của user 4 cho sản phẩm 103; kiểm tra lại bằng `findOne()`.

### `deleteMany()`

```javascript
db.comments.deleteMany({ post_id: 202 })
```

**Tác dụng:** xóa mọi comment thuộc bài viết 202; đây là thao tác phá hủy dữ liệu mẫu.

**Kết quả:** `deletedCount: 2` nếu chạy trên dữ liệu mới nạp.

**Bài tập:** trên database thực hành, đếm trước số hoạt động của user 3, xóa các hoạt động `post_view` của user đó, rồi đếm lại. Không chạy lệnh xóa nhiều document trên database ứng dụng.

## 3. Query operators

Các ví dụ dùng collection `reviews`; `find()` vẫn trả cursor, nên dùng `.toArray()` để xem kết quả trong `mongosh`.

### `$gt` — lớn hơn

```javascript
db.reviews.find({ rating: { $gt: 3 } }).toArray()
```

**Tác dụng/kết quả:** lọc điểm lớn hơn 3; dữ liệu mẫu khớp 4 review.

**Bài tập:** tìm review có rating lớn hơn 4.

### `$gte` — lớn hơn hoặc bằng

```javascript
db.reviews.find({ rating: { $gte: 4 } }).toArray()
```

**Tác dụng/kết quả:** lấy điểm từ 4 trở lên; khớp 4 review.

**Bài tập:** tìm sản phẩm có các review rating từ 3 trở lên và lọc riêng sản phẩm 101.

### `$lt` — nhỏ hơn

```javascript
db.reviews.find({ rating: { $lt: 4 } }).toArray()
```

**Tác dụng/kết quả:** lấy điểm dưới 4; khớp review điểm 3 và 2.

**Bài tập:** tìm review có rating nhỏ hơn 3.

### `$lte` — nhỏ hơn hoặc bằng

```javascript
db.reviews.find({ rating: { $lte: 3 } }).toArray()
```

**Tác dụng/kết quả:** lấy điểm không quá 3; khớp 2 review.

**Bài tập:** tìm comment có `post_id` nhỏ hơn hoặc bằng 201.

### `$eq` — bằng

```javascript
db.reviews.find({ rating: { $eq: 5 } }).toArray()
```

**Tác dụng/kết quả:** so sánh bằng tường minh; khớp 2 review. Với trường hợp đơn giản có thể viết `{ rating: 5 }`.

**Bài tập:** tìm review có `product_id` bằng 102 bằng cả cú pháp `$eq` và cú pháp rút gọn.

### `$ne` — khác

```javascript
db.reviews.find({ rating: { $ne: 5 } }).toArray()
```

**Tác dụng/kết quả:** lấy review có rating khác 5; khớp 4 document. MongoDB cũng có thể khớp document không có trường `rating`, vì vậy dữ liệu thực tế cần bảo đảm trường bắt buộc được ghi đầy đủ.

**Bài tập:** tìm các hoạt động có `activity` khác `product_view`.

### `$in` — thuộc danh sách

```javascript
db.reviews.find({ product_id: { $in: [101, 103] } }).toArray()
```

**Tác dụng/kết quả:** lấy review của sản phẩm 101 hoặc 103; khớp 4 document.

**Bài tập:** lọc comment thuộc `post_id` 201 hoặc 203.

### `$nin` — không thuộc danh sách

```javascript
db.reviews.find({ product_id: { $nin: [101, 102] } }).toArray()
```

**Tác dụng/kết quả:** loại review của sản phẩm 101 và 102; khớp review của sản phẩm 103. Tương tự `$ne`, `$nin` có thể khớp document thiếu trường được truy vấn.

**Bài tập:** tìm hoạt động có `user_id` không nằm trong `[1, 2]`.

### `$and` — đồng thời đúng nhiều điều kiện

```javascript
db.reviews.find({
  $and: [
    { product_id: 101 },
    { rating: { $gte: 4 } }
  ]
}).toArray()
```

**Tác dụng/kết quả:** chỉ lấy review vừa thuộc sản phẩm 101 vừa có điểm ít nhất 4; khớp 2 document. Các điều kiện khác trường cũng có thể viết gọn trong một object.

**Bài tập:** tìm comment thuộc bài 201 và do user 3 viết.

### `$or` — đúng ít nhất một điều kiện

```javascript
db.reviews.find({
  $or: [
    { rating: { $lte: 2 } },
    { rating: 5 }
  ]
}).toArray()
```

**Tác dụng/kết quả:** lấy review điểm 2 hoặc điểm 5; khớp 3 document.

**Bài tập:** tìm hoạt động là `post_view` hoặc có `product_id: 103`.

### `$regex` — tìm chuỗi theo biểu thức chính quy

```javascript
db.reviews.find({
  content: { $regex: "đẹp", $options: "i" }
}).toArray()
```

**Tác dụng/kết quả:** tìm nội dung có chuỗi “đẹp”; `i` bỏ phân biệt chữ hoa/chữ thường. Regex không tự bỏ dấu tiếng Việt.

**Bài tập:** tìm comment có từ “hữu ích”; thử bỏ `$options: "i"` và so sánh.

## 4. Update operators

### `$set` — gán giá trị

```javascript
db.reviews.updateOne(
  { product_id: 101, user_id: 2 },
  { $set: { content: "Nội dung mới.", updated_at: new Date() } }
)
```

**Tác dụng/kết quả:** thay `content` và `updated_at`, không thay các trường khác; update result báo số document khớp và đổi.

**Bài tập:** đặt rating của review user 3/product 101 thành 4, sau đó đọc lại document.

### `$inc` — tăng/giảm số

```javascript
db.reviews.updateOne(
  { product_id: 101, user_id: 2 },
  { $inc: { rating: 1 }, $set: { updated_at: new Date() } }
)
```

**Tác dụng/kết quả:** tăng rating từ 4 lên 5; `$inc` tạo trường số nếu trường đó chưa tồn tại.

**Bài tập:** giảm rating vừa tăng xuống 4 bằng `$inc: { rating: -1 }`. Ở ứng dụng thật cần giữ rating trong khoảng 1–5; không dùng `$inc` để bỏ qua validation nghiệp vụ.

### `$unset` — xóa một trường

```javascript
db.reviews.updateOne(
  { product_id: 101, user_id: 2 },
  { $set: { moderation_note: "Nội dung mẫu" } }
)
db.reviews.updateOne(
  { product_id: 101, user_id: 2 },
  { $unset: { moderation_note: "" } }
)
```

**Tác dụng/kết quả:** lệnh đầu tạo trường minh họa, lệnh sau xóa hẳn trường đó khỏi document; `$unset` không xóa document.

**Bài tập:** tạo rồi gỡ một trường `temporary_note` trong một review thực hành. Không dùng `$unset` lên `content` nếu muốn giữ document hợp lệ.

### `$push` — thêm phần tử vào mảng

```javascript
db.reviews.updateOne(
  { product_id: 101, user_id: 2 },
  { $push: { helpful_user_ids: 5 } }
)
```

**Tác dụng/kết quả:** thêm user 5 vào cuối mảng `helpful_user_ids`; nếu trường chưa tồn tại, MongoDB tạo mảng mới.

**Bài tập:** thêm user 6 vào `helpful_user_ids` của review product 101/user 1. Kiểm tra mảng sau khi cập nhật.

### `$pull` — gỡ các phần tử khớp khỏi mảng

```javascript
db.reviews.updateOne(
  { product_id: 101, user_id: 1 },
  { $pull: { helpful_user_ids: 3 } }
)
```

**Tác dụng/kết quả:** gỡ mọi phần tử bằng 3 khỏi mảng `helpful_user_ids`; document review vẫn còn.

**Bài tập:** gỡ user 2 khỏi mảng helpful của review product 101/user 1, rồi xác nhận user 3 vẫn còn.

> `helpful_user_ids` và `moderation_note` chỉ dùng để học các toán tử cập nhật. Chúng không thuộc schema review hiện đang được Laravel ghi.

## 5. Aggregation pipeline

`aggregate()` nhận một mảng stage. Mỗi stage nhận kết quả từ stage trước; kết quả cuối là cursor document. Ví dụ trong shell dùng `.toArray()` để hiển thị.

### `$match` — lọc document

```javascript
db.reviews.aggregate([
  { $match: { product_id: 101 } }
]).toArray()
```

**Tác dụng/kết quả:** giữ lại review sản phẩm 101; kết quả gồm 3 document, tương tự truy vấn `find()` cho điều kiện này.

**Bài tập:** thêm điều kiện rating từ 4 trở lên vào `$match`.

### `$group` — nhóm và tính toán

```javascript
db.reviews.aggregate([
  {
    $group: {
      _id: "$product_id",
      average_rating: { $avg: "$rating" },
      review_count: { $sum: 1 }
    }
  },
  { $sort: { _id: 1 } }
]).toArray()
```

**Tác dụng/kết quả:** gom review theo `product_id`, tính điểm trung bình và số review. Trên dữ liệu mẫu có ba nhóm: product 101 trung bình `4`, product 102 trung bình `3.5`, product 103 trung bình `4`; `review_count` lần lượt là `3`, `2`, `1`.

**Bài tập:** nhóm `user_activities` theo `activity`, tính số lần từng hoạt động xuất hiện.

### `$project` — định hình trường đầu ra

```javascript
db.reviews.aggregate([
  { $match: { product_id: 101 } },
  {
    $project: {
      _id: 0,
      product_id: 1,
      user_id: 1,
      rating: 1,
      content: 1
    }
  }
]).toArray()
```

**Tác dụng/kết quả:** chỉ xuất các trường được chọn và ẩn `_id`; vẫn còn 3 document. `$project` có thể đổi tên trường hoặc tạo trường tính toán.

**Bài tập:** chỉ xuất `user_id`, `activity` và `created_at` từ các hoạt động của user 1.

### `$sort` — sắp xếp

```javascript
db.reviews.aggregate([
  { $sort: { product_id: 1, rating: -1 } }
]).toArray()
```

**Tác dụng/kết quả:** sắp theo `product_id` tăng dần, rồi rating giảm dần; số document không đổi. `1` là tăng dần, `-1` là giảm dần.

**Bài tập:** sắp toàn bộ review theo `created_at` mới nhất trước.

### `$limit` — giới hạn số kết quả

```javascript
db.reviews.aggregate([
  { $sort: { rating: -1, created_at: -1 } },
  { $limit: 3 }
]).toArray()
```

**Tác dụng/kết quả:** chỉ trả 3 review đầu sau khi sắp xếp; cần đặt `$sort` trước nếu muốn “top 3” có ý nghĩa xác định.

**Bài tập:** lấy 2 comment mới nhất của post 201.

### `$skip` — bỏ qua một số kết quả

```javascript
db.reviews.aggregate([
  { $sort: { created_at: -1 } },
  { $skip: 2 },
  { $limit: 2 }
]).toArray()
```

**Tác dụng/kết quả:** bỏ qua 2 review mới nhất rồi lấy tối đa 2 review kế tiếp; cách này thường kết hợp với `$sort` và `$limit` để phân trang.

**Bài tập:** lấy trang thứ hai của danh sách review, mỗi trang 2 document.

### `$count` — đếm số document qua pipeline

```javascript
db.reviews.aggregate([
  { $match: { product_id: 101 } },
  { $count: "reviews_count" }
]).toArray()
```

**Tác dụng/kết quả:** trả một document `{ reviews_count: 3 }`. Nếu không có document qua được pipeline, `$count` trả mảng rỗng.

**Bài tập:** đếm số comment của post 202.

### `$unwind` — tách phần tử mảng thành document riêng

```javascript
db.reviews.aggregate([
  { $match: { product_id: 101 } },
  { $unwind: "$helpful_user_ids" },
  {
    $group: {
      _id: "$helpful_user_ids",
      helpful_votes: { $sum: 1 }
    }
  },
  { $sort: { _id: 1 } }
]).toArray()
```

**Tác dụng/kết quả:** review product 101/user 1 có mảng `[2, 3]`; `$unwind` tạo một dòng cho từng phần tử, sau đó `$group` đếm phiếu. Kết quả mẫu có user 2 và user 3, mỗi người một phiếu.

**Bài tập:** nhóm kết quả sau `$unwind` theo `product_id` để đếm tổng helpful vote của mỗi sản phẩm.

### `$lookup` — kết hợp collection trong MongoDB

```javascript
db.reviews.aggregate([
  {
    $lookup: {
      from: "user_activities",
      localField: "product_id",
      foreignField: "product_id",
      as: "product_activities"
    }
  },
  {
    $project: {
      _id: 0,
      product_id: 1,
      user_id: 1,
      rating: 1,
      activity_count: { $size: "$product_activities" }
    }
  },
  { $sort: { product_id: 1, user_id: 1 } }
]).toArray()
```

**Tác dụng/kết quả:** với mỗi review, tìm hoạt động trong collection `user_activities` có cùng `product_id`; mảng tìm được nằm trong `product_activities`. Trường `activity_count` cho biết số activity khớp theo sản phẩm (ví dụ product 101 có 3 activity mẫu).

**Bài tập:** đổi phép nối sang `user_id`, sau đó chiếu `activity_count` và `user_id` để xem hoạt động của cùng người viết review.

> `$lookup` chỉ nối các collection trong cùng MongoDB database. Nó không thể nối trực tiếp với bảng `products`, `users` hoặc `articles` trong MySQL; Laravel hiện dùng các ID số để liên kết logic giữa hai hệ quản trị.

## 6. Ghi nhớ khi thực hành

- Dùng `web_affiliate_mongodb_practice` cho các lệnh học tập; không chạy `deleteMany({})`, `drop()` hoặc `dropDatabase()` trên database ứng dụng.
- Seed chỉ nạp collection đang rỗng. Muốn bộ dữ liệu mới để làm lại từ đầu, hãy đổi tên database thực hành trong script sang một tên riêng khác; không xóa database cũ nếu còn cần bài làm.
- Dữ liệu mẫu dùng các ID MySQL giả lập. Khi kiểm tra quan hệ với dữ liệu Laravel thật, lấy ID thực từ MySQL trước và chỉ ghi document qua ứng dụng hoặc database thử nghiệm phù hợp.
- `reviews` và `comments` có `created_at`, `updated_at`; `user_activities` chỉ cần `created_at` vì activity là sự kiện đã xảy ra.
- `ObjectId` là định danh document MongoDB; `user_id`, `product_id`, `post_id` là ID số tham chiếu logic tới MySQL, không phải khóa ngoại được MongoDB cưỡng chế.
