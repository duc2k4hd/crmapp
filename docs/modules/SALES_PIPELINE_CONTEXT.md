# Context Phân Hệ: Quy Trình Bán Hàng (`SALES_PIPELINE_CONTEXT.md`)

1. **Mục tiêu:** Cho phép doanh nghiệp định nghĩa nhiều quy trình bán hàng (Bán lẻ, B2B, Dự án, Kỹ thuật, Dịch vụ, Đại lý) với các giai đoạn, xác suất và điều kiện kiểm soát chuẩn hóa.
2. **Phạm vi chức năng:** CRUD Quy trình bán hàng, cấu hình các Giai đoạn (tên, thứ tự, màu sắc, xác suất mặc định, loại dự báo, số ngày tối đa, trường bắt buộc, checklist bắt buộc, điều kiện chuyển bước, lý do thắng/thua).
3. **Nghiệp vụ:** Mỗi quy trình phải có ít nhất 1 giai đoạn đang mở và các giai đoạn kết thúc (`won`, `lost`). Không xóa giai đoạn đang có cơ hội gắn vào.
4. **Trường dữ liệu:** `sales_pipelines` (`id`, `code`, `name`, `description`, `is_default`, `is_active`), `pipeline_stages` (`pipeline_id`, `name`, `sort_order`, `color`, `default_probability`, `forecast_category` [open/won/lost], `max_days_in_stage`, `required_fields`, `required_checklist`, `is_active`).
5. **Database relationships:** `SalesPipeline` hasMany `PipelineStage`, `Opportunity`.
6. **Routes:** `/settings/pipelines`, `/settings/pipelines/{id}/stages` *(Kế hoạch Phase 3)*.
7. **Controllers:** `SalesPipelineController`.
8. **Services:** `StageTransitionValidator`.
9. **Actions:** `CreatePipelineAction`, `ReorderStagesAction`.
10. **Jobs:** Không.
11. **Events:** `PipelineStageUpdated`.
12. **Listeners:** Không.
13. **State Machine:** `is_active` bật/tắt; bảo vệ quy trình mặc định không bị vô hiệu hóa khi chưa có quy trình thay thế.
14. **Frontend components:** Màn hình cấu hình Pipeline kéo thả sắp xếp thứ tự giai đoạn, cấu hình checklist & trường bắt buộc.
15. **Validation:** `default_probability` trong `[0, 100]`, `sort_order` duy nhất trong pipeline.
16. **Công thức:** Không áp dụng trực tiếp.
17. **Module phụ thuộc:** `OPPORTUNITY`, `WORKFLOW`, `APPROVAL`.
18. **Edge cases:** Sửa xác suất mặc định của giai đoạn không tự ý ghi đè xác suất đã tùy chỉnh riêng trên các cơ hội đã đóng.
19. **Test cases:** Thuộc `TC-OPP-01..09`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 3)` — Đã hoàn tất `sales_pipelines`, `pipeline_stages`, `SalesPipelineSeeder` (8 giai đoạn chuẩn), `SalesPipelineController` và màn hình `/settings/pipelines`.
21. **Các vấn đề đã biết:** Kéo thả sắp xếp lại thứ tự giai đoạn trực tiếp trên UI có thể bổ sung khi cần tinh chỉnh nâng cao.
