# Context Phân Hệ: Chính Sách Giá (`PRICE_POLICY_CONTEXT.md`)

1. **Mục tiêu:** Quản lý tập trung các bảng giá (bán lẻ, bán buôn, đại lý, theo khách hàng/nhóm KH/dự án/số lượng/thời gian/ĐVT/tiền tệ) và xác định đơn giá chuẩn xác qua `PriceResolutionService`.
2. **Phạm vi chức năng:** CRUD Chính sách giá, thiết lập chi tiết mặt hàng/nhóm hàng/mức chiết khấu/số lượng tối thiểu, thiết lập mức độ ưu tiên, quy tắc cộng dồn, tính lại giá theo tỷ lệ, hiển thị lý do áp giá trên Báo giá/Đơn hàng, cảnh báo dưới giá sàn.
3. **Nghiệp vụ:** Khi nhiều chính sách cùng thỏa mãn điều kiện khách hàng + hàng hóa + ngày + ĐVT + SL, áp dụng quy tắc ưu tiên xác định (`priority ASC`, nếu bằng nhau lấy `unit_price ASC` — khớp quy tắc MISA đã xác minh); lưu snapshot `applied_policy_id` và version tại dòng chứng từ.
4. **Trường dữ liệu:** `price_policies` (`code`, `name`, `policy_type`, `priority`, `valid_from`, `valid_to`, `currency_code`, `target_scope` [all/customer_group/customer/project], `target_id`, `is_stackable`, `status`, `version`), `price_policy_items` (`price_policy_id`, `product_id`, `category_id`, `unit_id`, `min_quantity`, `unit_price`, `discount_type`, `discount_value`), `currencies`, `exchange_rates`.
5. **Database relationships:** `PricePolicy` hasMany `PricePolicyItem`; belongsTo `Currency`.
6. **Routes:** `/price-policies`, `/price-policies/resolve` *(Kế hoạch Phase 4)*.
7. **Controllers:** `PricePolicyController`.
8. **Services:** `PriceResolutionService`, `CurrencyExchangeService`.
9. **Actions:** `CreatePricePolicyAction`, `RecalculatePolicyItemsAction`.
10. **Jobs:** `ExpirePricePoliciesJob`.
11. **Events:** `PricePolicyPublished`.
12. **Listeners:** `AuditPricePolicyListener`.
13. **State Machine:** `draft` -> `active` -> `expired` | `inactive`.
14. **Frontend components:** Bảng cấu hình chính sách giá theo ma trận số lượng, Tooltip giải thích "Lý do áp dụng giá" trên dòng Báo giá/Đơn hàng.
15. **Validation:** `valid_to >= valid_from` (nếu có); `priority >= 1`; `min_quantity >= 0`; `unit_price >= 0`.
16. **Công thức:** Xem [PRICING_RULES.md](../PRICING_RULES.md) mục 4.
17. **Module phụ thuộc:** `PRODUCT`, `CUSTOMER`, `QUOTATION`, `ORDER`, `APPROVAL`.
18. **Edge cases:** Hai chính sách cùng `priority` với giá khác nhau; khách hàng thuộc 2 nhóm; giá áp xong thấp hơn `product.floor_price` kích hoạt cảnh báo/duyệt.
19. **Test cases:** `TC-PRICE-01..08`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 4)` — Đã hoàn tất `price_policies`, `price_policy_items`, `currencies`, `exchange_rates`, `PricingEngine`, `PriceResolutionService`, `PricePolicyController` (Web + `/api/v1/price-policies/resolve`) và kiểm thử qua `PricingEngineTest`, `ProductAndPricingTest`.
21. **Các vấn đề đã biết:** Cần lưu version hoặc snapshot chi tiết bảng giá khi chứng từ đã xác nhận để tránh sai lệch khi sửa lại bảng giá cũ.
