# Context Phân Hệ: Kho & Tồn Kho (`INVENTORY_CONTEXT.md`)

1. **Mục tiêu:** Quản lý chính xác tồn kho vật lý, tồn giữ hàng và tồn khả dụng thông qua Sổ cái tồn kho (`Inventory Ledger`), hỗ trợ cả chế độ kho nội bộ và chế độ đồng bộ ERP một nguồn chuẩn.
2. **Phạm vi chức năng:** Đa kho, Vị trí kho, Tồn đầu kỳ, Nhập/Xuất/Chuyển kho, Giữ hàng (`stock_reservations`), Giải phóng giữ hàng, Kiểm kê, Điều chỉnh, Hàng hỏng/Cách ly, Quản lý Serial/Số lô/Hạn sử dụng, Rebuild số dư từ Ledger.
3. **Nghiệp vụ:** Không cập nhật trực tiếp `stock_balances` bỏ qua `stock_movements`. Mọi nghiệp vụ giữ hàng/xuất kho phải chạy trong `DB::transaction` với `lockForUpdate()` trên bản ghi `(warehouse_id, product_id)`. Giữ hàng chỉ giảm `available_qty`, xuất kho mới giảm `on_hand_qty`.
4. **Trường dữ liệu:** `warehouses` (`code`, `name`, `source_of_truth` [internal/erp], `allow_negative_stock`, `is_quarantine`), `warehouse_locations`, `stock_balances` (`warehouse_id`, `product_id`, `on_hand_qty`, `reserved_qty`, `available_qty`, `incoming_qty`), `stock_movements` (`movement_no`, `warehouse_id`, `product_id`, `unit_id`, `movement_type`, `qty_delta`, `balance_after`, `reference_type`, `reference_id`, `lot_id`, `serial_id`, `idempotency_key`, `moved_at`), `stock_reservations`, `product_serials`, `product_lots`.
5. **Database relationships:** `Warehouse` hasMany `StockBalance`, `StockMovement`, `StockReservation`; `Product` hasMany `StockBalance`, `ProductSerial`, `ProductLot`.
6. **Routes:** `/warehouses`, `/stock-movements`, `/stock-balances`, `/stock-adjustments` *(Kế hoạch Phase 8)*.
7. **Controllers:** `WarehouseController`, `StockMovementController`, `StockAdjustmentController`.
8. **Services:** `InventoryLedgerService`, `StockReservationService`.
9. **Actions:** `ReserveStockAction`, `ReleaseReservationAction`, `IssueStockAction`, `ReceiveStockAction`, `TransferStockAction`, `RebuildStockBalancesAction`.
10. **Jobs:** `ReconcileStockBalancesJob`.
11. **Events:** `StockReserved`, `StockIssued`, `StockReceived`, `LowStockDetected`.
12. **Listeners:** `NotifyLowStockListener`.
13. **State Machine:** `stock_reservations.status`: `active` -> `fulfilled` | `partially_fulfilled` | `released` | `expired`. `product_serials.status`: `in_stock`, `reserved`, `delivered`, `returned`, `damaged`.
14. **Frontend components:** Màn hình Tồn kho theo kho/mặt hàng, Thẻ kho (Lịch sử xuất nhập tồn), Modal Chọn Serial/Lô khi xuất/nhập.
15. **Validation:** Không giữ/xuất vượt `available_qty`/`on_hand_qty` nếu `allow_negative_stock = false`; chặn quản lý kho cho sản phẩm `track_inventory = false`.
16. **Công thức:** `available_qty = on_hand_qty - reserved_qty` (không cộng `incoming_qty` vào tồn thực tế).
17. **Module phụ thuộc:** `PRODUCT`, `ORDER`, `DELIVERY`, `SALES_RETURN`, `PURCHASE_REQUEST`, `INTEGRATION`.
18. **Edge cases:** Hai đơn hàng bấm Giữ hàng cùng lúc cho 1 mặt hàng chỉ còn tồn = 5; xuất kho theo ĐVT thùng quy đổi ra 12 cái; hoàn hàng lỗi phải nhập vào kho cách ly (`is_quarantine = true`) chứ không vào kho bán được.
19. **Test cases:** `InventoryAndDeliveryTest` (`TC-INV-01..10`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 8)`.
21. **Các vấn đề đã biết:** Cần kiểm thử concurrency thực tế trên MySQL InnoDB.
