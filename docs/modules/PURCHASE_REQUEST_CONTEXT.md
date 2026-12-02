# Context Phân Hệ: Yêu Cầu Mua Hàng (`PURCHASE_REQUEST_CONTEXT.md`)

1. **Mục tiêu:** Khi đơn hàng không đủ tồn kho khả dụng hoặc cần đặt hàng riêng từ nhà cung cấp, cho phép lập và theo dõi yêu cầu mua hàng liên kết trực tiếp với đơn hàng nguồn.
2. **Phạm vi chức năng:** Tạo yêu cầu mua từ dòng thiếu tồn của Đơn hàng, gộp nhu cầu nhiều đơn, phê duyệt yêu cầu mua, cập nhật tiến độ đã đặt/đã nhận, liên kết chứng từ nhập kho, chuẩn bị đồng bộ sang ERP.
3. **Nghiệp vụ:** Không tạo trùng yêu cầu mua cho cùng phần số lượng thiếu đang mở; không tự động tăng tồn kho khi mới tạo yêu cầu mua (tồn kho chỉ tăng khi thực sự nhập kho qua `InventoryLedgerService`).
4. **Trường dữ liệu:** `purchase_requests` (`code`, `request_date`, `needed_date`, `expected_arrival_date`, `supplier_id`, `owner_id`, `status`, `approval_status`, `notes`, `version`), `purchase_request_lines` (`purchase_request_id`, `order_id`, `order_line_id`, `product_id`, `requested_qty`, `purchased_qty`, `received_qty`, `estimated_unit_cost`).
5. **Database relationships:** `PurchaseRequest` belongsTo `Supplier`, `User`; hasMany `PurchaseRequestLine`.
6. **Routes:** `/purchase-requests`, `/orders/{order}/purchase-requests/create` *(Kế hoạch Phase 8)*.
7. **Controllers:** `PurchaseRequestController`.
8. **Services:** `ShortageCalculationService`.
9. **Actions:** `CreatePurchaseRequestFromOrderAction`, `ReceivePurchaseRequestStockAction`.
10. **Jobs:** Không bắt buộc.
11. **Events:** `PurchaseRequestCreated`, `PurchaseRequestApproved`, `PurchaseGoodsReceived`.
12. **Listeners:** `UpdateIncomingStockQtyListener`.
13. **State Machine:** `draft` -> `pending_approval` -> `approved` -> `ordered` -> `partially_received` -> `received` | `cancelled` | `rejected`.
14. **Frontend components:** Nút "Tạo Yêu Cầu Mua" trên đơn hàng thiếu hàng, Danh sách Yêu cầu mua hàng.
15. **Validation:** `requested_qty > 0`; không vượt quá số lượng thiếu chưa được yêu cầu mua trên dòng đơn hàng.
16. **Công thức:** `shortage_qty = max(0, remaining_to_deliver - available_qty - already_requested_open_qty)`.
17. **Module phụ thuộc:** `ORDER`, `INVENTORY`, `SUPPLIER`, `APPROVAL`, `INTEGRATION`.
18. **Edge cases:** Hai nhân viên cùng bấm tạo yêu cầu mua cho cùng một đơn hàng thiếu hàng; hủy đơn hàng nguồn khi yêu cầu mua đã duyệt.
19. **Test cases:** `TC-PR-01..05`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 8; phân hệ mua hàng/PO đầy đủ tách phase mở rộng nếu cần).
21. **Các vấn đề đã biết:** Cần tránh hiểu nhầm `incoming_qty` thành tồn khả dụng để giữ hàng.
