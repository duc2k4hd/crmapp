# Phân Tích Phụ Thuộc Module & Tích Hợp (Integration & Module Dependencies)

- **Ngày cập nhật:** 02/12/2026
- **Mục tiêu:** Xác định đồ thị phụ thuộc giữa các phân hệ nội bộ CRM App và ma trận nguồn dữ liệu chính thức (**Source of Truth Matrix**) khi tích hợp hệ thống bên ngoài.

---

## 1. Đồ Thị Phụ Thuộc Nội Bộ (Dependency Graph)

```
[Phase 1: Auth, Settings, Shell, DataTable, Audit]
         │
         ▼
[Phase 2: Lead Pool -> Lead -> Customer & Contact & Addresses & Merge]
         │
         ▼
[Phase 3: Sales Pipeline -> Opportunity -> Activity & Timeline]
         │
         ▼
[Phase 4: Product -> Price Policy -> Promotion -> Pricing Engine]
         │
         ▼
[Phase 5: Quotation (Versioning, PDF, Approval)]
         │
         ▼
[Phase 6: Order (7-Axis State Machine) & Contract]
         │
         ├──► [Phase 7: Sales Recognition Ledger -> KPI]
         │
         ├──► [Phase 8: Inventory Ledger -> Reservation -> Delivery -> Purchase Request]
         │
         └──► [Phase 9: Invoice Request & Invoice -> Payment Allocation -> Receivable]
                   │
                   ▼
             [Phase 10: Sales Return (Điều chỉnh Kho, Doanh số, Công nợ, Hoàn tiền)]
                   │
                   ▼
[Phase 11-12: Customer Care (Care/Consult Cards, Ticket, Warranty) & Marketing Campaign]
                   │
                   ▼
[Phase 13-15: Targets, Reports, Workflow/Approval Automation, Custom Fields, Import/Export, API]
                   │
                   ▼
[Phase 16-19: Extended CRM (Project, Partner, Distributor, Field Sales, Portal) -> PWA -> Hardening -> Production]
```

### Quy tắc ràng buộc phụ thuộc
1. Không triển khai `Quotation` hoặc `Order` trước khi `Pricing Engine` và `Product/Customer` được kiểm thử.
2. Không triển khai `Sales Recognition` trước khi `Order` có State Machine hoàn chỉnh.
3. Không triển khai `Delivery` và `Sales Return` trước khi `Inventory Ledger` hoạt động qua `stock_movements`.
4. Không triển khai `Receivable` trước khi có `Payment Allocation` và chính sách ghi nhận phải thu thống nhất.
5. Mọi giao tiếp liên module phải đi qua **Domain Events + Transactional Outbox** sau khi DB transaction đã commit thành công.

---

## 2. Source Of Truth Matrix (Chế Độ Hoạt Động Độc Lập & Tích Hợp)

| Thực thể / Dữ liệu | Chế độ CRM Độc lập (Mặc định) | Chế độ Tích hợp Kế toán / ERP / Bên ngoài | Quy tắc chống xung đột |
|---|---|---|---|
| Ao cơ hội, Tiềm năng, Khách hàng, Liên hệ | CRM App là Source of Truth | CRM App làm chủ; đồng bộ 1 chiều sang Kế toán hoặc theo quy tắc ưu tiên trường | Ánh xạ qua `external_record_mappings` (`provider`, `external_id`, `sync_hash`); không cho 2 bên tự ghi đè vô hạn |
| Cơ hội, Báo giá | CRM App là Source of Truth | CRM App là Source of Truth | Không đồng bộ ngược sửa giá báo giá đã gửi từ bên ngoài |
| Đơn hàng | CRM App là Source of Truth | CRM App tạo đơn; trạng thái hạch toán/xuất kho có thể đồng bộ 1 chiều từ ERP về | Tách trường nội bộ CRM và trường phản ánh từ ERP |
| Tồn kho (Stock Balance) | Kho nội bộ CRM (`stock_movements`) là Source of Truth | Theo cấu hình từng kho: **Internal** hoặc **ERP Sync** (chỉ 1 nguồn chủ cho mỗi kho) | Cấm hai hệ thống cùng cộng/trừ một số dư kho |
| Hóa đơn điện tử hợp pháp | CRM lưu Đề nghị xuất hóa đơn & bản ghi tham chiếu | Nhà cung cấp Hóa đơn điện tử / Kế toán là Source of Truth | CRM không tự tạo số hóa đơn điện tử hợp pháp; chỉ nhận kết quả phát hành qua webhook/API |
| Khoản phải thu & Thực thu | CRM App (Receivable + Payment Allocation) là Source of Truth | Kế toán có thể là Source of Truth nếu bật đồng bộ tài chính | Đối soát định kỳ (Reconciliation job) phát hiện sai lệch trước khi điều chỉnh |
| Doanh số kinh doanh (Sales KPI) | CRM App (`sales_recognition_entries`) là Source of Truth | CRM App là Source of Truth | Phân biệt rạch ròi với doanh thu kế toán trên phần mềm kế toán |

---

## 3. Các Điểm Tích Hợp Chuẩn Bị Sẵn Adapter (`/api/v1/` & Adapters)

1. **Webform / Landing Page / Website bán hàng:** Tiếp nhận đầu mối vào Ao cơ hội với `idempotency_key` chống trùng khi gửi lại.
2. **Phần mềm Kế toán / ERP (tham khảo mô hình MISA AMIS Kế toán):** Đồng bộ Khách hàng, Hàng hóa, Combo, Đơn hàng, Hợp đồng, Giao hàng, Thực thu, Trả lại hàng bán.
3. **Hóa đơn điện tử:** Gửi đề nghị phát hành và nhận lại Số hóa đơn, Ký hiệu, Mã tra cứu, XML/PDF.
4. **SMTP / Email Marketing:** Gửi qua Queue & Delivery logs, hỗ trợ unsubscribe.
5. **Tổng đài VoIP & Nhắn tin (SMS, Zalo OA, Messenger):** Chỉ kích hoạt khi có API hợp pháp và token cấu hình trong Settings; tuyệt đối không giả lập nút gọi hay dùng cookie cá nhân.
6. **Đơn vị vận chuyển:** Cập nhật mã vận đơn và trạng thái giao hàng từ webhook có chữ ký xác thực.
