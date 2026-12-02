# Context Phân Hệ: Hóa Đơn (`INVOICE_CONTEXT.md`)

1. **Mục tiêu:** Quản lý đề nghị xuất hóa đơn, chứng từ bán hàng nội bộ và liên kết theo dõi hóa đơn điện tử hợp pháp phát hành qua nhà cung cấp/kế toán.
2. **Phạm vi chức năng:** Đề nghị xuất hóa đơn (từ 1 hoặc gộp nhiều đơn cùng khách hàng), xuất toàn phần/từng phần/theo đợt giao, hóa đơn điều chỉnh/thay thế, lưu số hóa đơn/ký hiệu/mã tra cứu/file PDF/XML, gửi email.
3. **Nghiệp vụ:** Chặn đề nghị xuất hóa đơn nếu đơn hàng có `sales_status = draft` (khớp quy tắc MISA) hoặc `order_status = draft/cancelled`. CRM **không** tự tuyên bố PDF tự sinh là hóa đơn điện tử hợp pháp; không tự hủy hóa đơn điện tử chỉ bằng cách xóa bản ghi CRM; không cho xuất trùng số lượng vượt số lượng đặt/giao hợp lệ.
4. **Trường dữ liệu:** `invoice_requests` (`code`, `customer_id`, `status`, `requested_by`, `approved_by`), `invoices` (`code`, `invoice_number`, `invoice_series`, `invoice_date`, `customer_id`, `tax_code_snapshot`, `legal_name_snapshot`, `billing_address_snapshot`, `recipient_email`, `invoice_kind` [internal/commercial/einvoice], `issuing_source`, `lookup_code`, `external_id`, `subtotal`, `tax_total`, `grand_total`, `status`, `version`), `invoice_lines`, `invoice_order_allocations` (`invoice_id`, `order_id`, `order_line_id`, `invoiced_qty`, `invoiced_amount`).
5. **Database relationships:** `Invoice` belongsTo `Customer`; hasMany `InvoiceLine`, `InvoiceOrderAllocation`; belongsToMany `Order`.
6. **Routes:** `/invoices`, `/invoice-requests`, `/orders/{order}/request-invoice` *(Kế hoạch Phase 9)*.
7. **Controllers:** `InvoiceController`, `InvoiceRequestController`.
8. **Services:** `InvoiceAggregationService`, `EInvoiceAdapterInterface`.
9. **Actions:** `RequestInvoiceAction`, `CreateInvoiceFromOrdersAction`, `SyncExternalInvoiceStatusAction`.
10. **Jobs:** `SyncPendingInvoicesJob`.
11. **Events:** `InvoiceRequested`, `InvoiceIssued`, `InvoiceAdjusted`.
12. **Listeners:** `UpdateOrderInvoiceStatusListener`, `CreateReceivableOnInvoiceIssuedListener` (nếu cấu hình nguồn phải thu là hóa đơn).
13. **State Machine:** `draft` -> `requested` -> `issued` -> `adjusted` | `replaced` | `cancelled`.
14. **Frontend components:** Danh sách Đề nghị xuất hóa đơn & Hóa đơn, Modal Gộp nhiều đơn hàng cùng khách hàng để xuất hóa đơn.
15. **Validation:** Tất cả đơn hàng được gộp phải cùng `customer_id` và `currency_code`; `SUM(invoiced_qty) <= order_line.ordered_qty - cancelled_qty`.
16. **Công thức:** Tính lại bằng `PricingEngine` khớp snapshot đơn hàng gốc.
17. **Module phụ thuộc:** `ORDER`, `CUSTOMER`, `DELIVERY`, `RECEIVABLE`, `INTEGRATION`, `AUDIT`.
18. **Edge cases:** Một đơn hàng xuất 2 hóa đơn theo 2 đợt giao; gộp 3 đơn hàng thành 1 hóa đơn; nhận webhook hóa đơn điều chỉnh giảm do trả hàng.
19. **Test cases:** `FinanceInvoicePaymentReceivableTest` (`TC-INVC-01..07`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 9)`.
21. **Các vấn đề đã biết:** Nghiệp vụ phát hành hóa đơn điện tử hợp pháp phụ thuộc tích hợp API nhà cung cấp thực tế ở Phase 15.
