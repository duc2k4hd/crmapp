# Context Phân Hệ: Giao Hàng (`DELIVERY_CONTEXT.md`)

1. **Mục tiêu:** Quản lý xuất kho và giao hàng nhiều đợt cho một đơn hàng, tách biệt rạch ròi thời điểm xuất kho và thời điểm khách hàng thực nhận.
2. **Phạm vi chức năng:** Tạo phiếu giao từ Đơn hàng (một phần hoặc toàn phần), nhiều phiếu giao trên 1 đơn, ghi nhận đơn vị vận chuyển/mã vận đơn/phí vận chuyển, gắn Serial/Lô, xác nhận xuất kho, xác nhận đã giao, xử lý giao thất bại & hoàn hàng, in phiếu giao/biên bản giao nhận.
3. **Nghiệp vụ:** Xuất kho (`issued`) trừ tồn thực tế qua `InventoryLedgerService`; Giao thành công (`delivered`) mới cộng `order_lines.delivered_qty` và cập nhật `orders.delivery_status`. Không cho giao vượt `ordered_qty - delivered_qty - cancelled_qty`. Hoàn hàng chuyển về kho kiểm tra/cách ly nếu hàng bị hư hại.
4. **Trường dữ liệu:** `deliveries` (`code`, `order_id`, `customer_id`, `warehouse_id`, `shipping_address_snapshot`, `receiver_name`, `receiver_phone`, `expected_delivery_date`, `issued_at`, `delivered_at`, `carrier_name`, `tracking_number`, `shipping_fee`, `status`, `handled_by`, `notes`, `version`), `delivery_lines` (`delivery_id`, `order_line_id`, `product_id`, `quantity`, `serial_ids_json`, `lot_id`).
5. **Database relationships:** `Delivery` belongsTo `Order`, `Customer`, `Warehouse`; hasMany `DeliveryLine`; morphMany `Attachment`.
6. **Routes:** `/deliveries`, `/orders/{order}/deliveries/create`, `/deliveries/{id}/issue`, `/deliveries/{id}/mark-delivered`, `/deliveries/{id}/print` *(Kế hoạch Phase 8)*.
7. **Controllers:** `DeliveryController`, `DeliveryStateController`.
8. **Services:** `DeliveryFulfillmentService`.
9. **Actions:** `CreateDeliveryAction`, `IssueDeliveryStockAction`, `ConfirmDeliveryDeliveredAction`, `MarkDeliveryFailedAction`.
10. **Jobs:** `CheckDeliveryDeadlinesJob`.
11. **Events:** `DeliveryIssued`, `DeliveryDelivered`, `DeliveryFailed`.
12. **Listeners:** `UpdateOrderDeliveryStatusListener`, `ActivateWarrantyOnDeliveryListener`.
13. **State Machine:** `draft` -> `pending_issue` -> `issued` -> `in_transit` -> `delivered` | `failed` -> `returned` (hoặc `cancelled` trước khi xuất kho).
14. **Frontend components:** Shared DataTable Giao hàng, Form tạo phiếu giao từ các dòng còn lại của Đơn hàng, Modal cập nhật mã vận đơn & biên bản ký nhận.
15. **Validation:** `SUM(active_deliveries.line_qty) <= order_line.ordered_qty - cancelled_qty`; kiểm tra đủ serial nếu hàng quản lý serial.
16. **Công thức:** `order.delivery_status = 'delivered'` khi mọi dòng hàng vật lý đều có `delivered_qty >= ordered_qty - cancelled_qty`.
17. **Module phụ thuộc:** `ORDER`, `INVENTORY`, `WARRANTY`, `INTEGRATION`, `DOCUMENT_TEMPLATE`.
18. **Edge cases:** Đơn hàng có cả hàng vật lý và dịch vụ (dịch vụ không qua phiếu xuất kho vật lý hoặc hoàn tất theo nghiệm thu riêng); giao lần 1 được 6/10, lần 2 giao 4/10 bị khách từ chối nhận 4 -> hoàn nhập kho.
19. **Test cases:** `InventoryAndDeliveryTest` (`TC-DEL-01..08`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 8)`.
21. **Các vấn đề đã biết:** Chưa có.
