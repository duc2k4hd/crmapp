# Context Phân Hệ: Khuyến Mại & Chiết Khấu (`PROMOTION_CONTEXT.md`)

1. **Mục tiêu:** Quản lý các chương trình khuyến mại, chiết khấu thương mại, giảm giá theo số lượng/tổng đơn và mua X tặng Y một cách kiểm soát, không gây âm đơn hàng.
2. **Phạm vi chức năng:** Giảm %, giảm số tiền, mua X tặng Y, giảm theo tổng đơn/nhóm hàng/khách hàng, quy tắc cộng dồn hay loại trừ, giới hạn mức giảm tối đa, hạn mức lượt dùng, hàng tặng theo dõi tồn kho.
3. **Nghiệp vụ:** Tách bạch chiết khấu từng dòng, chiết khấu toàn đơn, khuyến mại và hàng tặng; thứ tự áp dụng rõ ràng; tổng chiết khấu không vượt tổng giá trị hàng; hàng tặng vật lý vẫn trừ tồn kho thực tế.
4. **Trường dữ liệu:** `promotions` (`code`, `name`, `promo_type`, `valid_from`, `valid_to`, `is_stackable`, `priority`, `max_discount_amount`, `usage_limit`, `used_count`, `customer_scope`, `status`), `promotion_rules` (`promotion_id`, `min_qty`, `min_order_amount`, `discount_type`, `discount_value`, `gift_product_id`, `gift_qty`), `applied_promotions` (`document_type`, `document_id`, `promotion_id`, `discount_amount`).
5. **Database relationships:** `Promotion` hasMany `PromotionRule`, `AppliedPromotion`.
6. **Routes:** `/promotions`, `/promotions/evaluate` *(Kế hoạch Phase 4)*.
7. **Controllers:** `PromotionController`.
8. **Services:** `PromotionEvaluationService`, `PricingEngine`.
9. **Actions:** `ApplyPromotionToDocumentAction`.
10. **Jobs:** `ExpirePromotionsJob`.
11. **Events:** `PromotionApplied`.
12. **Listeners:** `AuditPromotionListener`.
13. **State Machine:** `draft` -> `active` -> `paused` | `expired` | `ended`.
14. **Frontend components:** Màn hình tạo Khuyến mại theo điều kiện (IF-THEN trực quan), Drawer chọn Khuyến mại hợp lệ trên Báo giá/Đơn hàng (hỗ trợ cả Mobile).
15. **Validation:** `max_discount_amount >= 0`; `usage_limit > 0` nếu có; kiểm tra `used_count < usage_limit` với lock khi xác nhận đơn.
16. **Công thức:** Xem [PRICING_RULES.md](../PRICING_RULES.md).
17. **Module phụ thuộc:** `PRODUCT`, `PRICE_POLICY`, `QUOTATION`, `ORDER`, `INVENTORY`.
18. **Edge cases:** Nhiều khuyến mại cộng dồn làm tổng giảm > giá trị hàng; hàng tặng hết tồn kho khi xuất đơn.
19. **Test cases:** `TC-PROMO-01..06`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 4)` — Đã hoàn tất `promotions`, `promotion_rules`, `PromotionEvaluationService`, `PromotionController` và kiểm thử qua `ProductAndPricingTest`.
21. **Các vấn đề đã biết:** Cần kiểm tra kỹ cách xử lý thuế của hàng tặng khuyến mại theo quy định doanh nghiệp cấu hình.
