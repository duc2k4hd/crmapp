# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 7 — Sales Recognition Ledger (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 8 — Inventory Ledger, Delivery nhiều đợt & Purchase Request (Kho nội bộ, giữ hàng reservation, xuất/nhập kho có `lockForUpdate()`, giao hàng nhiều đợt & yêu cầu mua hàng từ thiếu tồn)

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
| Phase 7 | Sales Recognition | Hoàn tất | 100% | Đã triển khai `2026_12_02_000007_create_sales_recognition_tables` (4 bảng ledger + cột snapshot `order_lines.is_sales_recognized`), `SalesRecognitionCalculator` (`pre_tax`/`post_tax`, loại hàng tặng & hàng không tính DS), `SalesAllocationSplitter` (Largest Remainder chính xác đến 1đ), `SalesRecognitionService` (Đề nghị -> Duyệt/Ghi có `idempotency_key` -> Từ chối -> Hủy sinh Reversal bất biến không hủy đơn + `reversePartial` cho trả hàng), Sổ cái `/sales-recognitions`, tích hợp Chi tiết Đơn hàng & KPI Doanh số thật trên Customer 360; 42/42 PHPUnit tests pass (374 assertions). |
| Phase 8–19 | Inventory & Delivery -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
