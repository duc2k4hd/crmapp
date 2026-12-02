# Context Phân Hệ: Đơn Hàng (`ORDER_CONTEXT.md`)

1. **Mục tiêu:** Quản lý đơn hàng bán với độ chính xác tài chính tuyệt đối, lưu snapshot dữ liệu bất biến và tách bạch 7 trục trạng thái nghiệp vụ.
2. **Phạm vi chức năng:** Tạo trực tiếp / từ Báo giá / Khách hàng / Cơ hội, Import, Nhân bản, Sửa (có kiểm soát khóa trường sau khi đề nghị/ghi doanh số), Phê duyệt, Xác nhận, Đề nghị/Ghi/Hủy doanh số, Giữ hàng, Tạo phiếu giao, Tạo yêu cầu mua hàng, Đề nghị xuất hóa đơn, Thanh toán, Trả hàng, Hủy đơn, PDF/Excel/Email.
3. **Nghiệp vụ:** Tách 7 trục trạng thái (`order_status`, `approval_status`, `sales_status`, `delivery_status`, `invoice_status`, `payment_status`, `return_status`). Không xóa đơn hàng đã phát sinh chứng từ; không sửa giá chứng từ cũ khi master data đổi.
4. **Trường dữ liệu:** `orders` (`code`, `customer_po`, `customer_id`, `contact_id`, `quotation_id`, `quotation_revision_id`, `opportunity_id`, `contract_id`, `sales_project_id`, `order_date`, `confirmed_at`, `expected_delivery_date`, `payment_due_date`, `currency_code`, `exchange_rate`, `payment_term_id`, `shipping_address_snapshot`, `billing_address_snapshot`, `receiver_name`, `receiver_phone`, `invoice_recipient_snapshot`, `owner_id`, `default_warehouse_id`, `shipping_method`, `shipping_fee`, `total_quantity`, `subtotal`, `discount_total`, `pre_tax_total`, `tax_total`, `grand_total`, `paid_amount`, `remaining_amount`, 7 cột `*_status`, `calculation_version`, `version`), `order_lines` (thêm `ordered_qty`, `reserved_qty`, `delivered_qty`, `returned_qty`, `cancelled_qty`, `invoiced_qty`, `warehouse_id`, `fulfillment_status`), `quotation_order_allocations`.
5. **Database relationships:** `Order` belongsTo `Customer`, `Contact`, `Quotation`, `Opportunity`, `Contract`, `Warehouse`; hasMany `OrderLine`, `Delivery`, `SalesRecognitionEntry`, `SalesReturn`, `StockReservation`; belongsToMany `Invoice` (`invoice_order_allocations`).
6. **Routes:** `/orders`, `/orders/create`, `/orders/{order}`, `/orders/{order}/edit`, `/orders/{order}/confirm`, `/orders/{order}/process`, `/orders/{order}/complete`, `/orders/{order}/cancel`, `/orders/{order}/print`, `/quotations/{quotation}/convert-order` *(Đã triển khai Phase 6)*.
7. **Controllers:** `OrderController`, `QuotationConversionController`.
8. **Services:** `PricingEngine`, `OrderLifecycleService`.
9. **Actions:** `SaveOrderAction`, `ConvertQuotationToOrderAction`.
10. **Jobs:** `CheckDeliveryDeadlinesJob`, `CheckPaymentDeadlinesJob`.
11. **Events:** `OrderCreated`, `OrderConfirmed`, `OrderCancelled`.
12. **Listeners:** `CreateReceivableOnOrderConfirmedListener` (tùy chính sách), `UpdateOrderProjectionsListener`.
13. **State Machine:** 7 trục độc lập — chi tiết [STATE_MACHINES.md](../STATE_MACHINES.md).
14. **Frontend components:** Shared DataTable Đơn hàng với multi-status badges, Quick Create & Full Order Builder, Detail View với các Tab Hàng hóa/Giao hàng/Doanh số/Hóa đơn/Thanh toán/Trả hàng.
15. **Validation:** Bắt buộc ít nhất 1 dòng hàng; chặn xác nhận nếu vượt hạn mức nợ (trừ khi qua phê duyệt ngoại lệ); backend tính lại `PricingEngine`.
16. **Công thức:** `remaining_to_deliver = ordered_qty - delivered_qty - cancelled_qty`.
17. **Module phụ thuộc:** `CUSTOMER`, `QUOTATION`, `CONTRACT`, `PRICING`, `SALES_RECOGNITION`, `INVENTORY`, `DELIVERY`, `INVOICE`, `PAYMENT`, `RECEIVABLE`, `SALES_RETURN`, `APPROVAL`.
18. **Edge cases:** Đơn đã thanh toán đủ nhưng chưa giao hàng; đơn giao 1 phần bị hủy phần còn lại; khóa sửa thông tin chung khi `sales_status IN (requested, recorded)`.
19. **Test cases:** `OrderAndContractTest` (`TC-ORD-01..10`; các trục giao hàng/doanh số/thanh toán/trả hàng mở rộng ở Phase 7–10).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 6)`.
21. **Các vấn đề đã biết:** Cần đồng bộ projection các trạng thái dẫn xuất an toàn qua transaction + job đối soát.
