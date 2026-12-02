# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 4 — Product & Pricing (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 5 — Quotation (Báo giá, Bảng hàng hóa tốc độ cao/Paste Excel, Revision Versioning, Phê duyệt cơ bản, PDF tiếng Việt, Chuyển đổi toàn phần/từng phần sang Đơn hàng)

---

## Bảng Theo Dõi Các Phase

| Phase | Tên Phase | Trạng thái | Tỷ lệ | Ghi chú thực tế |
|---|---|---|---|---|
| Phase 0 | Research & Architecture | Hoàn tất | 100% | Nghiên cứu MISA, 5 file research, 25 file docs lõi, 46 module contexts. |
| Phase 1 | Foundation | Hoàn tất | 100% | Auth 2FA, Settings, Audit Log, NumberSequence, Application Shell Desktop/Mobile, Shared Data Table, Vite `/public/assets/build/`. |
| Phase 2 | CRM Core | Hoàn tất | 100% | Ao Cơ Hội, Tiềm Năng (+ Lead Scoring + Chuyển đổi nguyên tử), Khách Hàng 360, Liên Hệ, Đa địa chỉ, Kiểm tra & Gộp trùng. |
| Phase 3 | Sales Pipeline | Hoàn tất | 100% | Quy trình bán hàng 8 giai đoạn, Cơ hội Kanban có validate backend, Stage History, Hoạt động đa đối tượng & Lịch làm việc. |
| Phase 4 | Product & Pricing | Hoàn tất | 100% | Đã triển khai `2026_12_02_000004_create_product_and_pricing_tables`, `ProductPricingSeeder`, `PricingEngine` (`bcmath`, 2 chế độ VAT, Largest Remainder, giá sàn, hàng tặng), `PriceResolutionService` (`priority ASC` -> `unit_price ASC`), `PromotionEvaluationService`, Hàng hóa & ĐVT quy đổi, Chính sách giá, Khuyến mại; 34/34 PHPUnit tests pass (247 assertions). |
| Phase 5–19 | Quotation -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
