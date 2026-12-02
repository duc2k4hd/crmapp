# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 8 — Inventory Ledger, Delivery nhiều đợt & Purchase Request (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 9 — Invoice, Payment Allocation & Receivable (Hóa đơn, Thực thu & Phân bổ thanh toán 1 phiếu thu -> nhiều đơn, Công nợ phải thu & Tuổi nợ)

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
| Phase 8 | Inventory & Delivery | Hoàn tất | 100% | Đã triển khai `2026_12_02_000008_create_inventory_delivery_and_purchase_request_tables` (8 bảng), `InventorySeeder` (`KHO-CHINH` & `KHO-CACHLY`), `InventoryLedgerService` (nhập/xuất/giữ hàng/giải phóng/rebuild với `lockForUpdate()` & `idempotency_key`), `DeliveryFulfillmentService` (giao nhiều đợt, tách bạch Xuất kho vs Đã giao, hoàn hàng vào kho cách ly), `PurchaseRequestService` (tính thiếu tồn chống trùng & nhập kho); 45/45 PHPUnit tests pass (424 assertions). |
| Phase 9–19 | Invoice & Receivable -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
