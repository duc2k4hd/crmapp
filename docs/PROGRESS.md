# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 5 — Quotation (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 6 — Order & Contract (Đơn hàng 7 trục State Machine, chuyển đổi toàn phần/từng phần từ Báo giá qua `quotation_order_allocations` và Hợp đồng)

---

## Bảng Theo Dõi Các Phase

| Phase | Tên Phase | Trạng thái | Tỷ lệ | Ghi chú thực tế |
|---|---|---|---|---|
| Phase 0 | Research & Architecture | Hoàn tất | 100% | Nghiên cứu MISA, 5 file research, 25 file docs lõi, 46 module contexts. |
| Phase 1 | Foundation | Hoàn tất | 100% | Auth 2FA, Settings, Audit Log, NumberSequence, Application Shell Desktop/Mobile, Shared Data Table, Vite `/public/assets/build/`. |
| Phase 2 | CRM Core | Hoàn tất | 100% | Ao Cơ Hội, Tiềm Năng (+ Lead Scoring + Chuyển đổi nguyên tử), Khách Hàng 360, Liên Hệ, Đa địa chỉ, Kiểm tra & Gộp trùng. |
| Phase 3 | Sales Pipeline | Hoàn tất | 100% | Quy trình bán hàng 8 giai đoạn, Cơ hội Kanban có validate backend, Stage History, Hoạt động đa đối tượng & Lịch làm việc. |
| Phase 4 | Product & Pricing | Hoàn tất | 100% | `PricingEngine` (`bcmath`, 2 chế độ VAT, Largest Remainder, giá sàn, hàng tặng), `PriceResolutionService`, `PromotionEvaluationService`, Hàng hóa & ĐVT quy đổi, Chính sách giá, Khuyến mại. |
| Phase 5 | Quotation | Hoàn tất | 100% | Đã triển khai `2026_12_02_000005_create_quotation_tables`, Models (`Quotation`, `QuotationRevision`, `QuotationLine`), `SaveQuotationAction` (tính lại tiền bằng `PricingEngine` server-side + lưu snapshot), `QuotationLifecycleService` (duyệt, chặn giá sàn, gửi/chấp nhận/từ chối, link chia sẻ bảo mật SHA-256 `/q/{token}`), `QuotationRevisionDiffService` (so sánh 2 phiên bản), giao diện lập báo giá tốc độ cao (tìm hàng server-side, tự áp giá, paste Excel), mẫu in A4 tiếng Việt, tích hợp Customer 360 & Cơ hội; pass toàn bộ PHPUnit tests. |
| Phase 6–19 | Order & Contract -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
