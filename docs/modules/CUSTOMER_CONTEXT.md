# Context Phân Hệ: Khách Hàng (`CUSTOMER_CONTEXT.md`)

1. **Mục tiêu:** Là hồ sơ trung tâm (Customer 360) lưu trữ toàn bộ thông tin định danh, đa địa chỉ, quan hệ liên hệ, lịch sử giao dịch, tài chính và chăm sóc của khách hàng cá nhân lẫn doanh nghiệp.
2. **Phạm vi chức năng:** CRUD Khách hàng (Cá nhân & Doanh nghiệp), quản lý nhiều địa chỉ (trụ sở, giao hàng, hóa đơn, kho...), Customer 360 dạng Tab, kiểm tra & gộp trùng có preview, thống kê doanh số/thực thu/công nợ/RFM.
3. **Nghiệp vụ:** Không xóa vật lý khách hàng đã có chứng từ; lưu snapshot địa chỉ vào báo giá/đơn hàng; gộp trùng dồn toàn bộ lịch sử và chứng từ sang bản ghi chính trong transaction và lưu `customer_merges` (không tự động gộp dữ liệu tài chính chưa xác nhận).
4. **Trường dữ liệu:** `customers` (`code`, `name`, `short_name`, `customer_type_id`, `customer_group_id`, `entity_kind` [individual/organization], `tax_code`, `representative_name`, `phone`, `normalized_phone`, `email`, `normalized_email`, `website`, `industry`, `company_size`, `source_id`, `source_lead_id`, `owner_id`, `became_customer_at`, `status`, `rating`, `price_policy_id`, `credit_limit`, `debt_days`, `payment_term_id`, `notes`, `version`), `customer_addresses`, `customer_merges`.
5. **Database relationships:** `Customer` hasMany `CustomerAddress`, `Opportunity`, `Quotation`, `Order`, `Contract`, `Invoice`, `Payment`, `Receivable`, `SupportTicket`, `Warranty`; belongsToMany `Contact` (qua `customer_contacts`).
6. **Routes:** `/customers`, `/customers/{id}` (360 view), `/customers/merge`, `/customers/{id}/addresses` *(Kế hoạch Phase 2)*.
7. **Controllers:** `CustomerController`, `CustomerAddressController`, `CustomerMergeController`.
8. **Services:** `Customer360SummaryService`, `CustomerDuplicateService`, `RfmSegmentationService`.
9. **Actions:** `CreateCustomerAction`, `UpdateCustomerAction`, `MergeCustomersAction`.
10. **Jobs:** `CheckCustomerInactivityJob`, `ImportCustomersJob`.
11. **Events:** `CustomerCreated`, `CustomersMerged`.
12. **Listeners:** `AuditCustomerMergeListener`.
13. **State Machine:** `new` (Khách mới), `active` (Đang giao dịch), `needs_care` (Cần chăm sóc), `inactive` (Ngừng giao dịch), `blacklisted`.
14. **Frontend components:** Desktop Customer List (theo ảnh mẫu), Customer 360 View (Header avatar viết tắt + 4 KPI cards + Tabs 360 + Timeline), Modal Gộp trùng từng trường.
15. **Validation:** MST duy nhất (nếu có và thuộc tổ chức); validate định dạng SĐT/Email; `credit_limit >= 0`, `debt_days >= 0`.
16. **Công thức:** Xem [REPORT_FORMULAS.md](../REPORT_FORMULAS.md) mục Khách hàng & RFM.
17. **Module phụ thuộc:** `LEAD`, `CONTACT`, `OPPORTUNITY`, `QUOTATION`, `ORDER`, `RECEIVABLE`, `ACTIVITY`, `AUDIT`.
18. **Edge cases:** Sửa địa chỉ khách hàng không làm đổi địa chỉ trên đơn hàng cũ; gộp 2 khách hàng đang có công nợ và lịch sử mua hàng.
19. **Test cases:** `TC-CUST-01..10`, `TC-DUP-01..07`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 2)` — Đã hoàn tất `customers`, `customer_addresses`, `customer_merges`, `CustomerController` (bao gồm Customer 360 & optimistic locking `version`), `MergeCustomersAction`, views `crm/customers/*` và kiểm thử qua `CustomerAndContactAndMergeTest`.
21. **Các vấn đề đã biết:** Các tab Cơ hội, Báo giá, Đơn hàng, Công nợ trên Customer 360 sẽ hiển thị dữ liệu thật khi hoàn thành Phase 3–9.
