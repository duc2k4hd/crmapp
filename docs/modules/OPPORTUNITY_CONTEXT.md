# Context Phân Hệ: Cơ Hội Bán Hàng (`OPPORTUNITY_CONTEXT.md`)

1. **Mục tiêu:** Theo dõi toàn bộ quá trình tư vấn, đàm phán, dự báo doanh số và tỷ lệ chốt đơn đối với từng nhu cầu mua hàng cụ thể của khách hàng.
2. **Phạm vi chức năng:** Tạo mới từ Tiềm năng/Khách hàng/Liên hệ, gắn sản phẩm quan tâm & đối thủ, Kanban Pipeline kéo thả có validate backend, chuyển giai đoạn, đánh dấu Thắng/Thua, mở lại có lý do, sinh Báo giá/Đơn hàng, lịch sử giai đoạn.
3. **Nghiệp vụ:** Một cơ hội có thể có nhiều báo giá nhưng chỉ lấy **1 nguồn giá trị chính thức** (nhập tay hoặc báo giá chính thức được chọn) để tính vào Pipeline; kéo thả Kanban gọi Action backend kiểm tra trường & checklist bắt buộc của giai đoạn.
4. **Trường dữ liệu:** `opportunities` (`code`, `name`, `customer_id`, `contact_id`, `source_lead_id`, `sales_project_id`, `pipeline_id`, `stage_id`, `expected_value`, `official_value`, `value_source`, `win_probability`, `weighted_value`, `expected_close_date`, `closed_at`, `status` [open/won/lost], `won_reason_id`, `lost_reason_id`, `close_note`, `budget_amount`, `need_summary`, `decision_maker_contact_id`, `owner_id`, `next_action`, `next_care_date`, `version`), `opportunity_products`, `opportunity_stage_histories`.
5. **Database relationships:** `Opportunity` belongsTo `Customer`, `Contact`, `SalesPipeline`, `PipelineStage`, `Lead`; hasMany `Quotation`, `Order`, `OpportunityProduct`, `OpportunityStageHistory`.
6. **Routes:** `/opportunities`, `/opportunities/kanban`, `/opportunities/{id}/move-stage`, `/opportunities/{id}/close` *(Kế hoạch Phase 3)*.
7. **Controllers:** `OpportunityController`, `OpportunityStageController`.
8. **Services:** `OpportunityForecastService`.
9. **Actions:** `MoveOpportunityStageAction`, `MarkOpportunityWonAction`, `MarkOpportunityLostAction`, `ReopenOpportunityAction`.
10. **Jobs:** `CheckStaleOpportunitiesJob`.
11. **Events:** `OpportunityStageChanged`, `OpportunityWon`, `OpportunityLost`.
12. **Listeners:** `NotifyStaleOpportunityListener`, `TriggerOpportunityWorkflowListener`.
13. **State Machine:** `open` -> `won` | `lost`; hỗ trợ mở lại về `open` kèm lý do và ghi stage history.
14. **Frontend components:** Kanban Board kéo thả (Alpine/Livewire), Data Table Cơ hội, Detail View với Progress Stage Bar & Tab Báo giá/Đối thủ/Hoạt động.
15. **Validation:** Validate checklist & trường bắt buộc của giai đoạn đích; bắt buộc lý do khi đánh dấu `lost` hoặc mở lại.
16. **Công thức:** `weighted_value = official_value * win_probability / 100`.
17. **Module phụ thuộc:** `SALES_PIPELINE`, `CUSTOMER`, `CONTACT`, `PRODUCT`, `QUOTATION`, `ORDER`, `ACTIVITY`, `COMPETITOR`.
18. **Edge cases:** Tạo 3 báo giá cho cùng 1 cơ hội không làm nhân 3 giá trị Pipeline; cơ hội không có `official_value` hoặc xác suất = 0.
19. **Test cases:** `TC-OPP-01..09`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 3)` — Đã hoàn tất `opportunities`, `opportunity_stage_histories`, `OpportunityForecastService`, `MoveOpportunityStageAction`, `ReopenOpportunityAction`, `OpportunityController`, giao diện Danh sách/Kanban/Chi tiết và kiểm thử qua `OpportunityAndActivityTest`, `OpportunityForecastServiceTest`.
21. **Các vấn đề đã biết:** Liên kết sinh Báo giá / Đơn hàng từ Cơ hội sẽ bổ sung ở Phase 5–6.
