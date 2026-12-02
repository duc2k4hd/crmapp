# Context Phân Hệ: Trả Lại Hàng Bán (`SALES_RETURN_CONTEXT.md`)

1. **Mục tiêu:** Xử lý đầy đủ nghiệp vụ khách trả lại hoặc đổi hàng, bảo đảm tính đúng giá/chiết khấu/thuế lịch sử và đồng bộ chính xác kho, doanh số, công nợ, hoàn tiền theo đúng trình tự thời gian.
2. **Phạm vi chức năng:** Trả toàn bộ/một phần/nhiều lần/từ nhiều đơn cùng khách hàng, phân loại lý do & tình trạng hàng (lỗi/hỏng/đạt chuẩn), quy trình phê duyệt, phiếu nhận & kiểm tra chất lượng, nhập kho phù hợp, giảm trừ doanh số, điều chỉnh công nợ/hoàn tiền.
3. **Nghiệp vụ:** Tuân thủ quy trình MISA + kiểm soát 4 bước: (1) Đề nghị -> (2) Phê duyệt -> (3) Nhận & Kiểm hàng nhập kho -> (4) Điều chỉnh tài chính (doanh số + phải thu/hoàn tiền). Không tự tăng tồn kho bán được khi chưa nhận hàng & kiểm định; không tự hoàn tiền khi mới tạo đề nghị; không dùng giá bán hiện tại để tính tiền trả lại.
4. **Trường dữ liệu:** `sales_returns` (`code`, `customer_id`, `order_id`, `delivery_id`, `invoice_id`, `return_date`, `reason_type`, `reason_note`, `handling_method` [credit_note/refund/exchange], `subtotal_return`, `tax_return`, `total_return_amount`, `sales_reversal_amount`, `status`, `approval_status`, `owner_id`, `version`), `sales_return_lines` (`sales_return_id`, `order_line_id`, `product_id`, `return_qty`, `unit_price_snapshot`, `discount_allocated_snapshot`, `tax_rate_snapshot`, `return_pre_tax_amount`, `return_tax_amount`, `return_total_amount`, `item_condition`), `sales_return_receipts` (`sales_return_id`, `warehouse_id`, `inspected_by`, `inspected_at`, `passed_qty`, `damaged_qty`).
5. **Database relationships:** `SalesReturn` belongsTo `Customer`, `Order`, `Delivery`, `Invoice`; hasMany `SalesReturnLine`, `SalesReturnReceipt`.
6. **Routes:** `/sales-returns`, `/orders/{order}/return`, `/sales-returns/{id}/approve`, `/sales-returns/{id}/receive`, `/sales-returns/{id}/finalize` *(Kế hoạch Phase 10)*.
7. **Controllers:** `SalesReturnController`.
8. **Services:** `SalesReturnPricingService`, `SalesReturnSettlementService`.
9. **Actions:** `CreateSalesReturnAction`, `ApproveSalesReturnAction`, `ReceiveInspectedReturnAction`, `FinalizeSalesReturnFinanceAction`.
10. **Jobs:** Không bắt buộc.
11. **Events:** `SalesReturnApproved`, `SalesReturnReceived`, `SalesReturnCompleted`.
12. **Listeners:** `ReverseSalesRecognitionOnReturnListener`, `AdjustReceivableOnReturnListener`, `ReceiveReturnedStockListener`.
13. **State Machine:** `draft` -> `pending_approval` -> `approved` -> `receiving` -> `inspecting` -> `completed` | `rejected` | `cancelled`.
14. **Frontend components:** Form Tạo Đề nghị trả hàng từ Đơn hàng (chỉ hiển thị số lượng còn quyền trả), Modal Kiểm hàng & Chọn kho nhập (Kho bán được vs Kho lỗi), Tab Trả hàng trên Đơn hàng & Customer 360.
15. **Validation:** `return_qty > 0` và `return_qty <= order_line.delivered_qty - order_line.returned_qty` (với hàng đã giao); khóa đơn hàng gốc nếu đang trong transaction trả hàng.
16. **Công thức:** Xem [FINANCIAL_RULES.md](../FINANCIAL_RULES.md) mục 4 và Kịch bản E2E Bước 6 (trả 2/10 SP: `1.800.000đ` trước thuế + `180.000đ` VAT = `1.980.000đ`).
17. **Module phụ thuộc:** `ORDER`, `DELIVERY`, `INVENTORY`, `SALES_RECOGNITION`, `RECEIVABLE`, `PAYMENT`, `INVOICE`, `APPROVAL`.
18. **Edge cases:** Trả 2 lần từ 1 dòng đơn hàng có chiết khấu toàn đơn lẻ; trả hàng sau khi khách đã thanh toán 100% đơn hàng; hàng trả bị lỗi phải vào kho cách ly.
19. **Test cases:** `EndToEndCrmAcceptanceTest` (`TC-RET-01..10`, `TC-E2E` Bước 1–8).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 10)`.
21. **Các vấn đề đã biết:** Chưa có.
