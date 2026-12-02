# Lịch Sử Thay Đổi (`CHANGELOG.md`)

## [0.2.0-phase1] - 02/12/2026
### Đã hoàn thành (Phase 1 — Foundation)
- Cài đặt `livewire/livewire` (`v4.4.10`) và `@fontsource/be-vietnam-pro` (font self-hosted).
- Thiết lập [config/crm.php](file:///e:/Project/Laravel/crmapp/config/crm.php), ép engine `InnoDB` trong `config/database.php`, tách disk `protected` và `private_exports` trong `config/filesystems.php`, cấu hình Vite build output về `/public/assets/build/`.
- Tạo migration `2026_12_02_000001_create_crm_foundation_tables.php`, các Eloquent models (`Department`, `UserSetting`, `Setting`, `NumberSequence`, `AuditLog`, `OutboxMessage`, `SavedView`, `SchedulerRun`), và `FoundationSeeder`.
- Triển khai `AppFormatter`, `NumberSequenceGenerator`, `AuditLoggerService`, `AppSettingsService`, `TotpService`, `GlobalSearchService`, middleware bảo mật (`SecurityHeadersMiddleware`, `EnsureUserIsActive`, `EnsureTwoFactorVerified`).
- Triển khai Auth (đăng nhập, quên/đặt lại mật khẩu, 2FA TOTP & recovery codes, đổi mật khẩu, quản lý phiên & đăng xuất thiết bị khác), Settings 5 nhóm + Sequence, Audit Log, Notifications, Protected Files, Desktop/Mobile Application Shell, Shared Data Table (`<x-crm.data-table>`).
- Pass 18/18 PHPUnit tests (114 assertions) và Laravel Pint.

## [0.1.0-phase0] - 02/12/2026
### Đã hoàn thành (Phase 0 — Research And Architecture)
- Audit toàn bộ dự án Laravel 13.45.0, PHP 8.4.4, MySQL 9.1.0, Vite 8.0.0, Tailwind CSS v4.
- Nghiên cứu hệ thống tài liệu chính thức MISA AMIS CRM (`helpcrm.misa.vn` & `amis.misa.vn`).
- Hoàn thiện 5 tài liệu nghiên cứu & đối chiếu trong `/docs/research/`:
  - `MISA_CRM_RESEARCH.md`, `MISA_FEATURE_INVENTORY.md`, `FEATURE_PARITY_MATRIX.md`, `BUSINESS_RULE_COMPARISON.md`, `INTEGRATION_DEPENDENCIES.md`.
- Cập nhật `/AGENTS.md` (bảo toàn cấu hình Laravel Boost + bổ sung quy tắc CRM App) và `/README.md`.
- Xây dựng bộ 25 tài liệu kiến trúc, nghiệp vụ, CSDL, công thức tính tiền, doanh số, báo cáo, bảo mật, UI/UX và kế hoạch kiểm thử trong `/docs/`.
- Xây dựng đầy đủ 46 tài liệu context chi tiết cho từng phân hệ trong `/docs/modules/`.
