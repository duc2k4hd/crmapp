# Tiến Độ Triển Khai Dự Án (`PROGRESS.md`)

- **Cập nhật lần cuối:** 02/12/2026
- **Phase đang thực hiện:** Phase 6 — Order & Contract (`Đã hoàn tất`)
- **Phase tiếp theo:** Phase 7 — Sales Recognition Ledger (Đề nghị ghi doanh số, Phê duyệt, Ghi nhận sổ cái doanh số bất biến, Chia doanh số nhiều nhân sự, Từ chối & Hủy ghi doanh số)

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
| Phase 6 | Order & Contract | Hoàn tất | 100% | Đã triển khai `2026_12_02_000006_create_order_and_contract_tables`, 5 Models (`Order`, `OrderLine`, `QuotationOrderAllocation`, `Contract`, `ContractAmendment`), Đơn hàng 7 trục State Machine độc lập, `SaveOrderAction` (PricingEngine server-side + khóa sửa sau xác nhận/doanh số), `ConvertQuotationToOrderAction` (chuyển đổi toàn phần/từng phần với `lockForUpdate()` chống vượt số lượng + tự giải phóng khi hủy đơn), `OrderLifecycleService` (ràng buộc chéo chống hủy), `ContractLifecycleService` & `ContractProgressService` (ký kết, phụ lục cộng dồn giá trị, tiến độ thực hiện đơn hàng, thanh lý/chấm dứt); 40/40 PHPUnit tests pass (347 assertions). |
| Phase 7–19 | Sales Recognition -> Production | Chưa bắt đầu | 0% | Phụ thuộc các Phase trước theo `DEVELOPMENT_PLAN.md`. |
