# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 10 — Sales Return & Kịch bản nghiệm thu E2E 8 bước (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 11 — Customer Care (Thẻ chăm sóc khách hàng, Phiếu tư vấn, Hỗ trợ / Support Ticket có SLA, Bảo hành theo Serial)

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
| Phase 10 | Sales Return & E2E 8 bước | Hoàn tất | 100% | Đã triển khai `2026_12_02_000010_create_sales_return_tables`, `SalesReturnService` 4 bước tách bạch (Đề nghị theo giá lịch sử -> Phê duyệt -> Nhận & kiểm hàng phân kho bán/kho cách ly -> Chốt giảm doanh số & bù trừ công nợ), và **Pass Kịch bản nghiệm thu E2E 8 bước bắt buộc** (`EndToEndCrmAcceptanceTest`); 49/49 PHPUnit tests pass (526 assertions). |
| Phase 11–19 | Customer Care -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
