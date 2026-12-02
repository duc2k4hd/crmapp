# Kế Hoạch Triển Khai Theo Phase (`DEVELOPMENT_PLAN.md`)

Hệ thống được triển khai tuần tự theo 19 Phase, không bỏ qua phase hay nhảy cóc module phụ thuộc trước khi phần nền tảng được nghiệm thu.

| Phase | Tên Phase | Phạm vi chính | Điều kiện tiên quyết |
|---|---|---|---|
| **Phase 0** | Research & Architecture | Nghiên cứu MISA, Feature Parity Matrix, 25 tài liệu lõi, 46 module contexts, ERD, State Machines | Đã hoàn tất audit dự án Laravel 13 |
| **Phase 1** | Foundation | App config (locale `vi`, `Asia/Ho_Chi_Minh`, `VND`), Auth + 2FA + Session, Admin seed, Application Shell (Desktop + Mobile), Shared Data Table, NumberSequence, Audit Foundation, Settings cơ bản, Vite output `/public/assets/` | Phase 0 hoàn tất |
| **Phase 2** | CRM Core | Ao Cơ Hội, Tiềm Năng (+ Scoring), Khách Hàng (Cá nhân/DN + Đa địa chỉ + 360 cơ bản), Liên Hệ, Tags, Duplicate Detection, Merge, Chuyển đổi Tiềm Năng nguyên tử | Phase 1 |
| **Phase 3** | Sales Pipeline | Quy trình bán hàng, Cơ hội, Kanban Pipeline kéo thả có validate, Stage History, Hoạt động (Nhiệm vụ, Cuộc gọi, Lịch hẹn, Ghi chú), Customer Timeline | Phase 2 |
| **Phase 4** | Product & Pricing | Hàng hóa, Danh mục, Thương hiệu, ĐVT & Quy đổi, Chính sách giá (`PriceResolutionService`), Thuế suất, Khuyến mại, `PricingEngine` (bcmath) | Phase 1 & 2 |
| **Phase 5** | Quotation | Báo giá, Bảng hàng hóa tốc độ cao (paste Excel), Revision History, Phê duyệt cơ bản, Mẫu in PDF tiếng Việt, Gửi email, Chuyển đổi toàn phần/từng phần sang Đơn hàng | Phase 3 & 4 |
| **Phase 6** | Order & Contract | Đơn hàng (7 trục State Machine), Hợp đồng, Phụ lục, PO khách hàng, Chứng từ liên quan | Phase 5 |
| **Phase 7** | Sales Recognition | Đề nghị ghi DS, Ghi DS, Từ chối, Hủy, Chia doanh số, `Sales Recognition Ledger`, KPI cơ bản | Phase 6 |
| **Phase 8** | Inventory & Delivery | Kho, `Stock Ledger`, Giữ hàng (`stock_reservations`), Xuất kho, Phiếu giao hàng nhiều đợt, Yêu cầu mua hàng | Phase 4 & 6 |
| **Phase 9** | Invoice & Receivable | Đề nghị xuất hóa đơn, Hóa đơn, Khoản phải thu (`receivables`), Thực thu (`payments`), `payment_allocations`, Công nợ, Tuổi nợ, Đối chiếu công nợ | Phase 6 & 8 |
| **Phase 10** | Sales Return | Đề nghị trả hàng, Phê duyệt, Nhận & kiểm tra hàng, Nhập kho, Giảm trừ doanh số, Điều chỉnh công nợ & Hoàn tiền | Phase 7, 8, 9 |
| **Phase 11** | Customer Care | Thẻ chăm sóc, Thẻ tư vấn, Hỗ trợ (Ticket SLA), Bảo hành (Serial/Kích hoạt), Customer 360 hoàn chỉnh | Phase 2, 6, 8 |
| **Phase 12** | Marketing | Chiến dịch Marketing, Thành viên, Attribution, Email Templates có kiểm soát consent/unsubscribe | Phase 2 & 7 |
| **Phase 13** | Reporting & KPI | Mục tiêu KPI, Dashboard tùy chỉnh hoàn chỉnh, 8 nhóm Báo cáo, Dự báo, Drill-down, Reconciliation | Phase 7, 9, 10, 12 |
| **Phase 14** | Automation | Workflow Engine (Outbox + chống vòng lặp), Approval Engine đa cấp, Custom Fields, Module Layouts, Scheduler (`crmapp:*`), Notification Center | Phase 1–13 |
| **Phase 15** | Import, Export & Integrations | Import nhiều sheet qua Queue, Export chống timeout/formula injection, REST API `/api/v1/`, Webhooks HMAC, Adapters Kế toán/e-Invoice | Phase 1–14 |
| **Phase 16** | Extended CRM | Dự án bán hàng, Đối tác, Đối thủ, Nhà cung cấp, Nhà phân phối (Sell-in/Sell-out), Đi tuyến, Cổng thông tin khách hàng | Phase 1–15 |
| **Phase 17** | PWA & Mobile | Manifest, Service Worker (chỉ cache static), Bottom Navigation, Bottom Sheets, Full-screen Selector/Dialog cho Báo giá & Đơn hàng, Responsive audit | Phase 1–16 |
| **Phase 18** | Hardening | Regression suite, Security audit, Benchmark 100k–1M bản ghi, Concurrency tests, Backup/Restore verification, E2E 8-step acceptance tests | Phase 1–17 |
| **Phase 19** | Production | Domain `crmapp.id.vn`, HTTPS, Queue workers, Cron scheduler, Logging, Health check, Production Readiness Checklist | Phase 18 pass 100% |
