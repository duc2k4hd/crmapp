# Context Phân Hệ: Thẻ Chăm Sóc Khách Hàng (`CUSTOMER_CARE_CONTEXT.md`)

1. **Mục tiêu:** Chuẩn hóa quy trình chăm sóc khách hàng chủ động theo kịch bản (sau gửi báo giá, sau mua hàng, định kỳ, VIP, lâu chưa mua, sắp hết bảo hành).
2. **Phạm vi chức năng:** Tạo thẻ chăm sóc thủ công hoặc tự động theo Workflow, theo dõi giai đoạn chăm sóc, ghi nhận kết quả tương tác, sinh thẻ tư vấn hoặc cơ hội mới khi phát sinh nhu cầu, chống tạo trùng thẻ tự động cho cùng sự kiện.
3. **Nghiệp vụ:** Mỗi thẻ chăm sóc gắn với `customer_id`/`lead_id`/`contact_id`, `care_type`, quy trình giai đoạn, mục tiêu và ngày chăm sóc tiếp theo; dùng `trigger_event_key` UNIQUE để ngăn Workflow sinh trùng thẻ cho cùng một sự kiện kích hoạt.
4. **Trường dữ liệu:** `care_cards` (`code`, `customer_id`, `contact_id`, `lead_id`, `order_id`, `care_type`, `stage`, `objective`, `summary`, `interested_products`, `outcome`, `next_care_date`, `owner_id`, `assigned_to`, `status`, `trigger_event_key`, `version`).
5. **Database relationships:** `CareCard` belongsTo `Customer`, `Contact`, `Lead`, `Order`; hasMany `ConsultationCard`, `Activity`.
6. **Routes:** `/care-cards` *(Kế hoạch Phase 11)*.
7. **Controllers:** `CareCardController`.
8. **Services:** `CareCardAutomationService`.
9. **Actions:** `CreateCareCardAction`, `AdvanceCareStageAction`, `EscalateToOpportunityAction`.
10. **Jobs:** `CreatePostPurchaseCareCardsJob`, `CheckInactiveCustomerCareJob`.
11. **Events:** `CareCardCreated`, `CareCardCompleted`.
12. **Listeners:** `CreateCareCardOnOrderDeliveredListener`.
13. **State Machine:** `new` -> `in_progress` -> `waiting_feedback` -> `completed` | `cancelled`.
14. **Frontend components:** Danh sách Thẻ chăm sóc, Detail Panel kèm nút tạo Cuộc gọi/Lịch hẹn/Thẻ tư vấn/Cơ hội.
15. **Validation:** Bắt buộc ít nhất 1 đối tượng (`customer_id` hoặc `lead_id`); `trigger_event_key` unique nếu sinh tự động.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `CUSTOMER`, `ACTIVITY`, `CONSULTATION`, `OPPORTUNITY`, `WARRANTY`, `WORKFLOW`.
18. **Edge cases:** Job kiểm tra khách 90 ngày chưa mua chạy lại nhiều lần không được tạo hàng loạt thẻ trùng cho cùng khách hàng trong cùng chu kỳ.
19. **Test cases:** `CustomerCareTest` (`TC-CARE-01..04`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 11)`.
21. **Các vấn đề đã biết:** Cần đối chiếu thêm chi tiết giao diện cấu hình quy trình Thẻ chăm sóc nếu có demo MISA.
