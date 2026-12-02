# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 3 — Sales Pipeline (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 4 — Product & Pricing (Hàng hóa, Danh mục, Thương hiệu, ĐVT & Quy đổi, Chính sách giá `PriceResolutionService`, Thuế suất, Khuyến mại, `PricingEngine` dùng `bcmath`)

---

## Bảng Theo Dõi Các Phase

| Phase | Tên Phase | Trạng thái | Tỷ lệ | Ghi chú thực tế |
|---|---|---|---|---|
| Phase 0 | Research & Architecture | Hoàn tất | 100% | Đã audit Laravel 13.45/PHP 8.4/MySQL 9.1; nghiên cứu `helpcrm.misa.vn` & `amis.misa.vn`; tạo đủ tài liệu `/docs/research/`, `/docs/`, `/docs/modules/` và cập nhật `AGENTS.md`, `README.md`. |
| Phase 1 | Foundation | Hoàn tất | 100% | Auth 2FA, Settings, Audit Log, NumberSequence, Application Shell Desktop/Mobile, Shared Data Table, Vite `/public/assets/build/`. |
| Phase 2 | CRM Core | Hoàn tất | 100% | Ao Cơ Hội, Tiềm Năng (+ Lead Scoring + Chuyển đổi nguyên tử), Khách Hàng 360, Liên Hệ, Đa địa chỉ, Kiểm tra & Gộp trùng. |
| Phase 3 | Sales Pipeline | Hoàn tất | 100% | Đã triển khai `2026_12_02_000003_create_sales_pipeline_and_activity_tables`, `SalesPipelineSeeder` (8 giai đoạn chuẩn), `OpportunityForecastService` (`bcmath`), `MoveOpportunityStageAction`, `ReopenOpportunityAction`, Kanban kéo thả có validate backend, `Activity` đa đối tượng & tách `planned_date`/`due_date`, Lịch tháng, Customer 360 Tabs Cơ Hội & Hoạt Động; 27/27 PHPUnit tests pass (199 assertions). |
| Phase 4–19 | Product & Pricing -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
