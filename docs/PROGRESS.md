# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 2 — CRM Core (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 3 — Sales Pipeline (Cơ Hội Bán Hàng, Quy Trình Bán Hàng, Kanban Pipeline, Lịch Sử Giai Đoạn, Hoạt Động & Timeline)

---

## Bảng Theo Dõi Các Phase

| Phase | Tên Phase | Trạng thái | Tỷ lệ | Ghi chú thực tế |
|---|---|---|---|---|
| Phase 0 | Research & Architecture | Hoàn tất | 100% | Đã audit Laravel 13.45/PHP 8.4/MySQL 9.1; nghiên cứu `helpcrm.misa.vn` & `amis.misa.vn`; tạo đủ tài liệu `/docs/research/`, `/docs/`, `/docs/modules/` và cập nhật `AGENTS.md`, `README.md`. |
| Phase 1 | Foundation | Hoàn tất | 100% | Đã thiết lập `config/crm.php`, `InnoDB` engine, migrations & `FoundationSeeder`, `AppFormatter`, `NumberSequenceGenerator`, `AuditLoggerService`, `AppSettingsService`, `TotpService`, `GlobalSearchService`, Auth + 2FA + Session, Security Headers, Protected File Controller, Desktop/Mobile Application Shell, Shared Data Table, Vite build `/public/assets/build/`. |
| Phase 2 | CRM Core | Hoàn tất | 100% | Đã triển khai `2026_12_02_000002_create_crm_core_tables`, `CrmCoreSeeder`, `DuplicateDetectionService`, `LeadScoringService`, `ClaimLeadPoolAction`, `ConvertLeadAction`, `MergeCustomersAction`, Ao Cơ Hội, Tiềm Năng, Khách Hàng 360, Liên Hệ, Đa địa chỉ, Gộp trùng, mở rộng Global Search; 23/23 PHPUnit tests pass (164 assertions). |
| Phase 3–19 | Sales Pipeline -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
