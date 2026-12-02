# Lịch Sử Thay Đổi (`CHANGELOG.md`)

## [1.1.0-rbac-dlp] - 02/12/2026
### Đã hoàn thành (Phân Quyền Đội Nhóm RBAC 2 Lớp & Chống Rò Rỉ Dữ Liệu DLP — ADR-007)
- Tạo migration `2026_12_02_000016_create_rbac_and_team_security_tables.php` (`roles`, `permissions`, `role_permissions` và bổ sung `role_id`, `must_change_password`, `locked_reason`, `locked_at` trên `users`).
- Xây dựng `RbacSeeder` khởi tạo 31 quyền chi tiết theo phân hệ và 6 vai trò chuẩn (`super_admin`, `sales_manager`, `sales_rep`, `accountant`, `warehouse`, `cskh`) có cache quyền theo `role_id` (tự động xóa cache khi sửa vai trò).
- Triển khai lớp bảo vệ 2 tầng: Middleware `crm.permission` (`EnsureHasPermission`) chặn cứng vượt quyền ở tầng Route (403 + ghi `AuditLog` `security.access_denied`) và `DataScopeService` lọc phạm vi `all`/`department`/`own` chống IDOR trên Khách hàng, Báo giá, Đơn hàng, Tìm kiếm `Ctrl+K` (403 + ghi `security.idor_blocked`).
- Bổ sung cơ chế chống tung dữ liệu ra ngoài (DLP): chặn xuất CSV với vai trò không được bật `can_export_data` + `data.export`, ghi log `dlp.csv_exported` mỗi lần xuất, che SĐT/Email chống chụp màn hình hàng loạt (`mask_contact_info`), bắt buộc đổi mật khẩu lần đầu (`must_change_password`), và khóa tài khoản kèm đá văng toàn bộ phiên đăng nhập tức thì.
- Xây dựng 2 màn hình Quản trị chỉ dành cho Toàn Quyền: Nhân Sự & Phòng Ban (`/admin/users`) và Ma Trận Vai Trò & Phân Quyền (`/admin/roles`); tự động ẩn mục không có quyền trên Sidebar, Mobile Drawer và `Ctrl+K`.

## [1.0.1-polish] - 02/12/2026
### Hoàn thiện hậu kiểm & nâng cấp trải nghiệm toàn hệ thống
- Bổ sung `InventorySeeder` vào `DatabaseSeeder` để quá trình khởi tạo mới (`migrate --seed`) tự động tạo sẵn `KHO-CHINH` và `KHO-CACHLY`.
- Mở rộng `GlobalSearchService` (`Ctrl+K`) hỗ trợ tìm kiếm trực tiếp `SupportTicket`, `Warranty` (theo mã phiếu & số Serial), `Campaign`, đồng thời bổ sung đầy đủ 34 lối tắt phân hệ từ Phase 1 đến Phase 19.
- Tách bạch và hoàn thiện giao diện di động (`Mobile Quick Create` + `Mobile Full Navigation Drawer`) và đăng ký Service Worker `/sw.js` trong layout chính.
- Bổ sung `AllRoutesSmokeTest` kiểm chứng 100% 46 màn hình GET chính + `/health` + Global Search đều render `200 OK` sau khi seed đầy đủ; nâng tổng bộ kiểm thử lên **58/58 PHPUnit tests (692 assertions, 0 failed)**.

## [1.0.0-release] - 02/12/2026
### Đã hoàn thành (Phase 15–19 — Import/Export, Webhook HMAC, Extended CRM, PWA & Production Readiness)
- Tạo migration `2026_12_02_000015_create_integration_and_extended_crm_tables.php` (`webhook_endpoints`, `webhook_deliveries`, `import_batches`, `sales_projects`, `partners`) và 5 Models tương ứng.
- Triển khai `SafeCsvExportService` (xuất CSV UTF-8 BOM chống Formula Injection `=`, `+`, `-`, `@`), `CsvImportService` (nhập CSV Khách hàng lọc trùng SĐT/Email/MST + log lô) và `WebhookDispatcherService` (ký `HMAC-SHA256`, bí mật mã hóa encrypted, idempotency chống gửi trùng).
- Xây dựng giao diện `/integrations` (Xuất/Nhập CSV, Webhook, Dự án bán hàng, Đối tác/NCC), cấu hình PWA (`public/manifest.webmanifest`, `public/sw.js` không cache dữ liệu nhạy cảm) và endpoint `/health` kiểm tra kết nối DB sẵn sàng Production.
- Pass toàn bộ **56/56 PHPUnit tests (640 assertions, 0 failed)**, Laravel Pint và Vite production build.

## [0.15.0-phase14] - 02/12/2026
### Đã hoàn thành (Phase 14 — Automation, Workflow Engine, Approval đa cấp & Custom Fields)
- Tạo migration `2026_12_02_000014_create_automation_and_customization_tables.php` (6 bảng: `workflow_rules`, `workflow_execution_logs`, `approval_workflows`, `approval_requests`, `custom_fields`, `custom_field_values`) và 6 Models tương ứng.
- Triển khai `WorkflowEngineService` (đánh giá điều kiện bằng whitelist toán tử an toàn, không dùng `eval`, chống vòng lặp qua `idempotency_key` unique), `ApprovalEngineService` (duyệt đa cấp tuần tự có lịch sử từng bước) và `CustomFieldService` (chặn ghi đè trường tài chính lõi, validate kiểu dữ liệu).
- Xây dựng giao diện quản trị `/automation` và thêm vào Sidebar.
- Pass 55/55 PHPUnit tests (617 assertions), Laravel Pint và Vite build.

## [0.14.0-phase13] - 02/12/2026
### Đã hoàn thành (Phase 13 — Targets, Business Reports & Executive Dashboard)
- Tạo migration `2026_12_02_000013_create_sales_targets_table.php` và Model `SalesTarget`.
- Triển khai `BusinessReportService` tuân thủ 100% công thức trong `REPORT_FORMULAS.md` bằng `bcmath` (Doanh số thuần, Thực thu verified, Công nợ & 5 bậc tuổi nợ, Pipeline & Weighted Forecast, Win Rate, Tỷ lệ chuyển đổi Lead & Báo giá duy nhất, Top Khách hàng, Top Hàng hóa và đo lường đạt KPI `evaluateTarget()`).
- Hoàn thiện `DashboardController` với số liệu thật 100% cho toàn bộ chỉ tiêu kinh doanh; xây dựng giao diện Trung tâm Báo cáo `/reports` và Mục tiêu KPI `/targets`, thêm nhóm Báo Cáo & KPI vào Sidebar.
- Pass 54/54 PHPUnit tests (600 assertions), Laravel Pint và Vite build.

## [0.13.0-phase12] - 02/12/2026
### Đã hoàn thành (Phase 12 — Marketing Campaigns & Attribution)
- Tạo migration `2026_12_02_000012_create_marketing_campaign_tables.php` (`campaigns`, `campaign_members`, `campaign_attributions`) và 3 Models tương ứng.
- Triển khai `CampaignService` (quản lý thành viên, ghi nhận opt-out/unsubscribe, phân bổ doanh số đơn hàng có `lockForUpdate()` chặn tổng tỷ trọng > 100% chống đếm trùng ROI, và tính CPL/CPA/ROI chuẩn bằng `bcmath`).
- Xây dựng giao diện `/campaigns`, `/campaigns/{campaign}` và tích hợp vào Sidebar.
- Pass 53/53 PHPUnit tests (581 assertions), Laravel Pint và Vite build.

## [0.12.0-phase11] - 02/12/2026
### Đã hoàn thành (Phase 11 — Customer Care: Chăm sóc, Tư vấn, Ticket SLA & Bảo hành)
- Tạo migration `2026_12_02_000011_create_customer_care_tables.php` (6 bảng: `care_cards`, `consultation_cards`, `support_tickets`, `ticket_messages`, `warranties`, `warranty_claims`) và 6 Models tương ứng.
- Triển khai `CustomerCareService`: Thẻ chăm sóc chống sinh trùng bằng `trigger_event_key`, Phiếu tư vấn liên kết 2 chiều, Support Ticket tự tính SLA theo mức độ ưu tiên (`urgent`/`high`/`medium`/`low`), tách bạch ghi chú nội bộ vs phản hồi khách (chỉ ghi `first_responded_at` khi phản hồi công khai, không tự đánh dấu `resolved`), mở lại ticket (`reopen_count`), và Bảo hành theo Serial + đổi mới Serial có lưu `old_serial_snapshot`.
- Xây dựng giao diện `/care-cards`, `/support-tickets`, `/warranties` (có tra cứu nhanh theo số Serial) và thêm nhóm Chăm Sóc Khách Hàng vào Sidebar.
- Pass 52/52 PHPUnit tests (562 assertions), Laravel Pint và Vite build.

## [0.11.0-phase10] - 02/12/2026
### Đã hoàn thành (Phase 10 — Sales Return & Nghiệm thu E2E 8 bước)
- Tạo migration `2026_12_02_000010_create_sales_return_tables.php` (`sales_returns`, `sales_return_lines`, `sales_return_receipts`) và 3 Models tương ứng.
- Triển khai `SalesReturnService` theo quy trình 4 bước tách bạch: (1) Đề nghị tính theo giá/chiết khấu/thuế lịch sử đơn gốc, (2) Phê duyệt, (3) Nhận & kiểm hàng phân kho (`KHO-CHINH` hàng đạt chuẩn vs `KHO-CACHLY` hàng lỗi), (4) Chốt tài chính (tự động ghi giảm doanh số qua `SalesRecognitionService::reversePartial()`, bù trừ giảm công nợ qua `ReceivableService::adjust()` và cập nhật `orders.return_status`).
- Xây dựng giao diện `/sales-returns`, `/orders/{order}/return`, tích hợp vào Chi tiết Đơn hàng và Sidebar.
- Hoàn thành và Pass **Kịch bản nghiệm thu E2E 8 bước bắt buộc** (`EndToEndCrmAcceptanceTest`) khớp 100% từng đồng trên sổ cái tồn kho, doanh số, thực thu, công nợ và Customer 360.
- Pass 49/49 PHPUnit tests (526 assertions), Laravel Pint và Vite build.

## [0.10.0-phase9] - 02/12/2026
### Đã hoàn thành (Phase 9 — Invoice, Payment Allocation & Receivable)
- Tạo migration `2026_12_02_000009_create_finance_tables.php` (6 bảng: `invoices`, `invoice_order_allocations`, `receivables` với unique `(source_type, source_id)`, `receivable_adjustments`, `payments`, `payment_allocations`) và 6 Models tương ứng.
- Triển khai `ReceivableService` (chính sách một nguồn phải thu duy nhất chống đếm trùng, tự động sinh khoản phải thu khi xác nhận đơn hàng, điều chỉnh công nợ có lý do, tính lại số dư & đồng bộ `orders.payment_status`, báo cáo tuổi nợ 5 bậc bằng `bcmath`).
- Triển khai `InvoiceService` (chặn đơn hàng `sales_status = draft` hoặc `order_status = draft/cancelled`, hỗ trợ gộp nhiều đơn cùng khách hàng, phát hành hóa đơn và cập nhật `orders.invoice_status`).
- Triển khai `PaymentAllocationService` (xác minh thực thu trước khi phân bổ, phân bổ 1 phiếu thu cho nhiều khoản phải thu với `lockForUpdate()`, quản lý tiền trả trước `unallocated_amount`).
- Xây dựng giao diện `/invoices`, `/payments`, `/receivables`, tích hợp nút đề nghị xuất hóa đơn vào Chi tiết Đơn hàng, thêm nhóm Tài Chính vào Sidebar và hoàn thiện đủ 4 KPI thật (Doanh số, Thực thu, Công nợ, Đơn hàng) + Tab `Công Nợ` trên Customer 360.
- Pass 48/48 PHPUnit tests (473 assertions), Laravel Pint và Vite build.

## [0.9.0-phase8] - 02/12/2026
### Đã hoàn thành (Phase 8 — Inventory Ledger, Delivery & Purchase Request)
- Tạo migration `2026_12_02_000008_create_inventory_delivery_and_purchase_request_tables.php` (8 bảng: `warehouses`, `stock_balances`, `stock_movements`, `stock_reservations`, `deliveries`, `delivery_lines`, `purchase_requests`, `purchase_request_lines`), 8 Models và `InventorySeeder` (`KHO-CHINH` mặc định và `KHO-CACHLY` hàng hỏng).
- Triển khai `InventoryLedgerService` (nhập/xuất/giữ hàng/giải phóng giữ hàng/rebuild số dư trong `DB::transaction` + `lockForUpdate()`, `available_qty = on_hand_qty - reserved_qty`, chặn âm kho, chống lặp bằng `idempotency_key`).
- Triển khai `DeliveryFulfillmentService` (tạo nhiều phiếu giao trên 1 đơn hàng, tách bạch bước `issued` trừ tồn vật lý với bước `delivered` cộng `order_lines.delivered_qty` & cập nhật `orders.delivery_status`, hỗ trợ hoàn hàng giao thất bại về kho chính hoặc kho cách ly).
- Triển khai `PurchaseRequestService` (tính số lượng thiếu tồn thực tế chống tạo trùng yêu cầu mua mở, phê duyệt và xác nhận nhập kho tăng tồn thật).
- Xây dựng giao diện `/inventory`, `/deliveries`, `/purchase-requests`, tích hợp vào Chi tiết Đơn hàng và Sidebar.
- Pass 45/45 PHPUnit tests (424 assertions), Laravel Pint và Vite build.

## [0.8.0-phase7] - 02/12/2026
### Đã hoàn thành (Phase 7 — Sales Recognition Ledger)
- Tạo migration `2026_12_02_000007_create_sales_recognition_tables.php` (`sales_recognition_requests`, `sales_recognition_entries`, `sales_recognition_allocations`, `sales_recognition_reversals`, bổ sung cột snapshot `order_lines.is_sales_recognized`) và 4 Models tương ứng.
- Triển khai `SalesRecognitionCalculator` (`pre_tax`/`post_tax`, tự loại bỏ hàng tặng và sản phẩm `is_sales_recognized = false`), `SalesAllocationSplitter` (chia tỷ lệ doanh số đa nhân sự bằng Largest Remainder Method chính xác đến 1đ), và `SalesRecognitionService` (Đề nghị -> Duyệt/Ghi có `idempotency_key` chống ghi trùng -> Từ chối -> Hủy sinh bút toán đảo `Reversal` không xóa lịch sử và không tự hủy đơn + `reversePartial` sẵn sàng cho Trả hàng).
- Xây dựng `SalesRecognitionController`, Sổ cái Doanh số `/sales-recognitions`, tích hợp khối quản lý Ghi nhận Doanh số vào Chi tiết Đơn hàng, Sidebar và KPI Doanh số thật trên Customer 360.
- Pass 42/42 PHPUnit tests (374 assertions), Laravel Pint và Vite build.

## [0.7.0-phase6] - 02/12/2026
### Đã hoàn thành (Phase 6 — Order & Contract)
- Tạo migration `2026_12_02_000006_create_order_and_contract_tables.php` (`contracts`, `contract_amendments`, `orders`, `order_lines`, `quotation_order_allocations`, `contract_orders`) và 5 Models tương ứng.
- Triển khai Đơn hàng với 7 trục trạng thái độc lập (`order_status`, `approval_status`, `sales_status`, `delivery_status`, `invoice_status`, `payment_status`, `return_status`), `SaveOrderAction` (`PricingEngine` server-side + khóa chỉnh sửa khi đã xác nhận hoặc đã đề nghị/ghi doanh số), và `OrderLifecycleService` (xác nhận, thực hiện, hoàn tất, hủy đơn có kiểm tra ràng buộc chéo).
- Triển khai `ConvertQuotationToOrderAction` chuyển đổi toàn phần/từng phần từ Báo giá sang nhiều Đơn hàng với `lockForUpdate()` trên dòng báo giá chống race condition vượt số lượng, tự cập nhật `converted` khi đủ và giải phóng allocation khi hủy đơn.
- Triển khai `ContractLifecycleService` & `ContractProgressService` (tạo/sửa hợp đồng, xác nhận ký kết, thêm phụ lục cộng dồn giá trị & gia hạn, gắn nhiều đơn hàng, tính tỷ lệ thực hiện `%` bằng `bcmath`, thanh lý, chấm dứt).
- Tích hợp Đơn hàng & Hợp đồng vào Sidebar, Customer 360 (KPI `orders_count`, nút `+ Đơn Hàng`, Tab `Đơn Hàng`), Chi tiết Báo giá (nút `Chuyển Thành Đơn Hàng`) và Global Search; đồng thời sửa đồng bộ prop `:rows` trên `<x-crm.data-table>` cho Báo giá/Đơn hàng/Hợp đồng.
- Pass 40/40 PHPUnit tests (347 assertions), Laravel Pint và Vite build.

## [0.6.0-phase5] - 02/12/2026
### Đã hoàn thành (Phase 5 — Quotation / Báo giá)
- Tạo migration `2026_12_02_000005_create_quotation_tables.php` (`quotations`, `quotation_revisions`, `quotation_lines`) và 3 Models tương ứng, liên kết ngược từ `Customer` và `Opportunity`.
- Triển khai `SaveQuotationAction` (tính lại toàn bộ tiền phía server bằng `PricingEngine`, lưu snapshot khách hàng/hàng hóa/đơn vị, tự tạo `QuotationRevision` mới và reset trạng thái duyệt khi sửa báo giá đã gửi/đã duyệt).
- Triển khai `QuotationLifecycleService` (gửi duyệt, phê duyệt, từ chối duyệt có lý do, đánh dấu gửi khách có chặn duyệt & cảnh báo giá sàn, khách chấp nhận/từ chối, tạo & thu hồi link chia sẻ bảo mật SHA-256 `/q/{token}`) và `QuotationRevisionDiffService` (so sánh chênh lệch chính xác 2 phiên bản).
- Xây dựng `QuotationController`, `PublicQuotationShareController` và 4 giao diện (`index`, `form` tốc độ cao hỗ trợ tìm hàng server-side/tự áp giá/paste từ Excel, `show` kèm so sánh 2 revision, `print` mẫu A4 tiếng Việt nhúng `Be Vietnam Pro`).
- Tích hợp Báo giá vào Sidebar, Global Search, Customer 360 Tab `Báo Giá` và nút `+ Tạo Báo Giá` trên Chi tiết Cơ hội.
- Pass toàn bộ PHPUnit test suite (`QuotationTest` + 34 tests cũ), Laravel Pint và Vite build.

## [0.5.0-phase4] - 02/12/2026
### Đã hoàn thành (Phase 4 — Product & Pricing Engine)
- Tạo migration `2026_12_02_000004_create_product_and_pricing_tables.php`, 10 Models và `ProductPricingSeeder` (tiền tệ VND/USD, ĐVT chuẩn, danh mục, thương hiệu).
- Triển khai `PricingEngine` (`v1`, 100% `bcmath`, hỗ trợ giá trước/sau thuế, nhiều thuế suất, hàng không chịu thuế, hàng tặng, phí giao hàng, phân bổ chiết khấu toàn đơn Largest Remainder chính xác đến 1 đồng, kiểm tra giá sàn).
- Triển khai `PriceResolutionService` (ưu tiên `priority ASC` -> `unit_price ASC`, trả về lý do áp giá & cảnh báo giá sàn) và `PromotionEvaluationService` (chặn trần `max_discount_amount`, hỗ trợ hàng tặng).
- Xây dựng Controllers, API `/api/v1/products/search`, `/api/v1/price-policies/resolve`, giao diện Hàng hóa & ĐVT quy đổi, Chính sách giá, Khuyến mại và mở rộng Global Search.
- Pass 34/34 PHPUnit tests (247 assertions), Laravel Pint và Vite build.

## [0.4.0-phase3] - 02/12/2026
### Đã hoàn thành (Phase 3 — Sales Pipeline & Activities)
- Tạo migration `2026_12_02_000003_create_sales_pipeline_and_activity_tables.php`, 7 Models (`SalesPipeline`, `PipelineStage`, `Opportunity`, `OpportunityStageHistory`, `Activity`, `ActivityRelation`, `ActivityReminder`) và `SalesPipelineSeeder` (8 giai đoạn chuẩn).
- Triển khai `OpportunityForecastService` (`bcmath` tính doanh số kỳ vọng), `MoveOpportunityStageAction` (validate `required_fields` & `required_checklist`, ghi `opportunity_stage_histories`), `ReopenOpportunityAction`, `CreateActivityAction` (đa đối tượng không nhân bản), `RescheduleActivityPlannedDateAction` (giữ nguyên `due_date`).
- Cập nhật `ConvertLeadAction` tạo đồng thời Cơ hội trong cùng DB transaction khi chuyển đổi Tiềm năng; cập nhật `DashboardController`, `GlobalSearchService` và Customer 360 Tabs `Cơ Hội` & `Hoạt Động`.
- Xây dựng giao diện Danh sách Cơ hội, Kanban Pipeline kéo thả, Chi tiết Cơ hội, Cấu hình Quy trình bán hàng, Công việc hôm nay và Lịch làm việc.
- Pass 27/27 PHPUnit tests (199 assertions), Laravel Pint và Vite build.

## [0.3.0-phase2] - 02/12/2026
### Đã hoàn thành (Phase 2 — CRM Core)
- Tạo migration `2026_12_02_000002_create_crm_core_tables.php`, 12 Eloquent Models và `CrmCoreSeeder` (nguồn tiềm năng, nhóm/loại khách hàng).
- Triển khai `DuplicateDetectionService`, `LeadScoringService`, `ClaimLeadPoolAction`, `ConvertLeadAction`, `MergeCustomersAction` (đầy đủ `DB::transaction`, `lockForUpdate()`, optimistic concurrency `version`, lưu lịch sử `lead_conversions` và `customer_merges`).
- Triển khai giao diện & controller cho **Ao Cơ Hội** (kèm `/api/v1/lead-pools/ingest` idempotent), **Tiềm Năng** (kèm preview chuyển đổi), **Khách Hàng & Customer 360** (đa địa chỉ, ghi chú, lịch sử, gộp trùng), **Liên Hệ** (đánh dấu nghỉ việc giữ nguyên lịch sử).
- Mở rộng `GlobalSearchService` tìm kiếm Khách hàng, Liên hệ, Tiềm năng, Ao cơ hội tiếng Việt có dấu & không dấu.
- Pass 23/23 PHPUnit tests (164 assertions), Laravel Pint và Vite build.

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
