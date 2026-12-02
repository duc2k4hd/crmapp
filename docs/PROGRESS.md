# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 14 — Automation, Workflow Engine, Approval đa cấp & Custom Fields (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 15 — Import/Export CSV/Excel an toàn (chống Formula Injection) & REST API v1 + Webhook HMAC

---

## Bảng Theo Dõi Các Phase

| Phase | Tên Phase | Trạng thái | Tỷ lệ | Ghi chú thực tế |
|---|---|---|---|---|
| Phase 0 | Research & Architecture | Hoàn tất | 100% | Nghiên cứu MISA, 5 file research, 25 file docs lõi, 46 module contexts. |
| Phase 1 | Foundation | Hoàn tất | 100% | Auth 2FA, Settings, Audit Log, NumberSequence, Application Shell Desktop/Mobile, Shared Data Table, Vite `/public/assets/build/`. |
| Phase 2 | CRM Core | Hoàn tất | 100% | Ao Cơ Hội, Tiềm Năng (+ Lead Scoring + Chuyển đổi nguyên tử), Khách Hàng 360, Liên Hệ, Đa địa chỉ, Kiểm tra & Gộp trùng. |
| Phase 3 | Sales Pipeline | Hoàn tất | 100% | Quy trình bán hàng 8 giai đoạn, Cơ hội Kanban có validate backend, Stage History, Hoạt động đa đối tượng & Lịch làm việc. |
| Phase 4 | Product & Pricing | Hoàn tất | 100% | `PricingEngine` (`bcmath`, 2 chế độ VAT, Largest Remainder, giá sàn, hàng tặng), `PriceResolutionService`, `PromotionEvaluationService`, Hàng hóa & ĐVT quy đổi, Chính sách giá, Khuyến mại. |
| Phase 5 | Quotation | Hoàn tất | 100% | Báo giá, `SaveQuotationAction`, `QuotationLifecycleService`, `QuotationRevisionDiffService`, Paste Excel, Link bảo mật `/q/{token}`, mẫu in A4 tiếng Việt. |
| Phase 6 | Order & Contract | Hoàn tất | 100% | Đơn hàng 7 trục State Machine độc lập, chuyển đổi toàn phần/từng phần từ Báo giá (`lockForUpdate()`), Hợp đồng & Phụ lục + Tiến độ thực hiện. |
| Phase 7 | Sales Recognition | Hoàn tất | 100% | Sổ cái Ghi nhận Doanh số bất biến, `SalesRecognitionCalculator`, `SalesAllocationSplitter` (Largest Remainder), `idempotency_key`, đảo bút toán Reversal & KPI Doanh số thật trên Customer 360. |
| Phase 8 | Inventory & Delivery | Hoàn tất | 100% | Sổ cái tồn kho (`InventoryLedgerService` + `lockForUpdate()`), Giữ hàng, Giao hàng nhiều đợt tách bạch Xuất kho vs Đã giao, Hoàn hàng kho cách ly, Yêu cầu mua hàng từ thiếu tồn. |
| Phase 9 | Invoice, Payment & Receivable | Hoàn tất | 100% | Hóa đơn (chặn đơn `sales_status = draft`), Thanh toán & Phân bổ đa đơn + tiền trả trước, Công nợ một nguồn duy nhất & 5 bậc tuổi nợ, đủ 4 KPI thật trên Customer 360. |
| Phase 10 | Sales Return & E2E 8 bước | Hoàn tất | 100% | Trả lại hàng bán 4 bước tách bạch (Kho bán/cách ly + giảm doanh số + bù trừ công nợ) & Pass Kịch bản nghiệm thu E2E 8 bước bắt buộc. |
| Phase 11 | Customer Care | Hoàn tất | 100% | Thẻ chăm sóc (`trigger_event_key`), Phiếu tư vấn, Ticket SLA 4 mức ưu tiên & Reopen, Bảo hành theo Serial + Đổi mới Serial lưu vết. |
| Phase 12 | Marketing & Attribution | Hoàn tất | 100% | Chiến dịch Marketing, quản lý thành viên & opt-out, Attribution chống đếm trùng (>100%), tính CPL/CPA/ROI bằng `bcmath`. |
| Phase 13 | Targets, Reports & Dashboard | Hoàn tất | 100% | `BusinessReportService`, Dashboard kinh doanh số liệu thật 100%, Trung tâm Báo cáo `/reports`, Mục tiêu KPI `/targets`. |
| Phase 14 | Automation & Custom Fields | Hoàn tất | 100% | Đã triển khai `2026_12_02_000014_create_automation_and_customization_tables` (6 bảng), `WorkflowEngineService` (không `eval`, chống vòng lặp bằng `idempotency_key`), `ApprovalEngineService` (duyệt đa cấp tuần tự), `CustomFieldService` (chặn ghi đè trường tài chính lõi), giao diện `/automation`; 55/55 PHPUnit tests pass (617 assertions). |
| Phase 15–19 | Import/Export & API -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
