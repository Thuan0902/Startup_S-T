// Seed an isolated practice database; this script never drops or clears data.
var webAffiliatePracticeDb = db.getSiblingDB("web_affiliate_mongodb_practice");

var webAffiliateSampleData = {
    reviews: [
        {
            product_id: 101,
            user_id: 1,
            rating: 5,
            content: "Áo khoác đẹp, chất liệu tốt.",
            helpful_user_ids: [2, 3],
            created_at: new Date("2026-04-01T09:00:00Z"),
            updated_at: new Date("2026-04-01T09:00:00Z"),
        },
        {
            product_id: 101,
            user_id: 2,
            rating: 4,
            content: "Giá hợp lý, chất lượng tốt.",
            created_at: new Date("2026-04-02T10:30:00Z"),
            updated_at: new Date("2026-04-02T10:30:00Z"),
        },
        {
            product_id: 101,
            user_id: 3,
            rating: 3,
            content: "Mẫu đẹp nhưng size hơi nhỏ.",
            created_at: new Date("2026-04-03T08:15:00Z"),
            updated_at: new Date("2026-04-03T08:15:00Z"),
        },
        {
            product_id: 102,
            user_id: 1,
            rating: 5,
            content: "Thiết kế đẹp, rất đáng tiền.",
            created_at: new Date("2026-04-04T11:00:00Z"),
            updated_at: new Date("2026-04-04T11:00:00Z"),
        },
        {
            product_id: 102,
            user_id: 2,
            rating: 2,
            content: "Sản phẩm chưa đúng mong đợi.",
            created_at: new Date("2026-04-05T13:45:00Z"),
            updated_at: new Date("2026-04-05T13:45:00Z"),
        },
        {
            product_id: 103,
            user_id: 4,
            rating: 4,
            content: "Phù hợp làm quà tặng.",
            created_at: new Date("2026-04-06T15:20:00Z"),
            updated_at: new Date("2026-04-06T15:20:00Z"),
        },
    ],
    comments: [
        {
            post_id: 201,
            user_id: 2,
            content: "Bài viết hữu ích, gợi ý rõ ràng.",
            created_at: new Date("2026-04-07T08:00:00Z"),
            updated_at: new Date("2026-04-07T08:00:00Z"),
        },
        {
            post_id: 201,
            user_id: 1,
            content: "Mình đã mua sản phẩm qua liên kết, giao hàng nhanh.",
            created_at: new Date("2026-04-07T09:30:00Z"),
            updated_at: new Date("2026-04-07T09:30:00Z"),
        },
        {
            post_id: 201,
            user_id: 3,
            content: "Mong có thêm thông tin về kích cỡ.",
            created_at: new Date("2026-04-08T10:15:00Z"),
            updated_at: new Date("2026-04-08T10:15:00Z"),
        },
        {
            post_id: 202,
            user_id: 2,
            content: "Phần so sánh giá rất hữu ích.",
            created_at: new Date("2026-04-09T12:00:00Z"),
            updated_at: new Date("2026-04-09T12:00:00Z"),
        },
        {
            post_id: 202,
            user_id: 4,
            content: "Đánh giá chất liệu chi tiết hơn nhé.",
            created_at: new Date("2026-04-10T14:00:00Z"),
            updated_at: new Date("2026-04-10T14:00:00Z"),
        },
        {
            post_id: 203,
            user_id: 1,
            content: "Sản phẩm 103 phù hợp làm quà.",
            created_at: new Date("2026-04-11T16:30:00Z"),
            updated_at: new Date("2026-04-11T16:30:00Z"),
        },
    ],
    user_activities: [
        {
            user_id: 1,
            activity: "product_view",
            product_id: 101,
            created_at: new Date("2026-04-01T08:45:00Z"),
        },
        {
            user_id: 2,
            activity: "product_view",
            product_id: 101,
            created_at: new Date("2026-04-01T09:15:00Z"),
        },
        {
            user_id: 3,
            activity: "review_create",
            product_id: 101,
            created_at: new Date("2026-04-03T08:10:00Z"),
        },
        {
            user_id: 1,
            activity: "post_view",
            post_id: 201,
            created_at: new Date("2026-04-07T07:50:00Z"),
        },
        {
            user_id: 2,
            activity: "comment_create",
            post_id: 201,
            created_at: new Date("2026-04-07T08:05:00Z"),
        },
        {
            user_id: 4,
            activity: "product_view",
            product_id: 103,
            created_at: new Date("2026-04-06T15:00:00Z"),
        },
        {
            user_id: 1,
            activity: "product_view",
            product_id: 102,
            created_at: new Date("2026-04-04T10:45:00Z"),
        },
        {
            user_id: 3,
            activity: "post_view",
            post_id: 202,
            created_at: new Date("2026-04-09T11:30:00Z"),
        },
    ],
};

for (const [collectionName, documents] of Object.entries(webAffiliateSampleData)) {
    const collection = webAffiliatePracticeDb.getCollection(collectionName);
    const existingCount = collection.countDocuments();

    if (existingCount > 0) {
        print(`${collectionName}: skipped; ${existingCount} document(s) already exist.`);
        continue;
    }

    const result = collection.insertMany(documents);
    print(`${collectionName}: inserted ${Object.keys(result.insertedIds).length} document(s).`);
}

print(`Practice database: ${webAffiliatePracticeDb.getName()}`);
