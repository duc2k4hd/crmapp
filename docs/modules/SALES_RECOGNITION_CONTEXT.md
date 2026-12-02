# Context Phân Hệ: Ghi Nhận Doanh Số (`SALES_RECOGNITION_CONTEXT.md`)

1. **Mục tiêu:** Quản lý minh bạch và bất biến toàn bộ quy trình đề nghị, phê duyệt, ghi nhận, chia tỷ lệ, từ chối, hủy và điều chỉnh giảm doanh số bán hàng.
2. **Phạm vi chức năng:** Đề nghị ghi DS (đơn lẻ & hàng loạt), Phê duyệt/Ghi DS, Từ chối ghi, Yêu cầu hủy/Hủy DS, Chia doanh số cho nhiều nhân sự/nhóm, Sổ cái doanh số bất biến (`Sales Recognition Ledger`), Tự động giảm doanh số khi trả hàng.
3. **Nghiệp vụ:** Tuân thủ tuyệt đối [SALES_RECOGNITION_RULES.md](../SALES_RECOGNITION_RULES.md). Không ghi nhận sản phẩm có `is_sales_recognized = false`. Hủy doanh số tạo reversal entry, không xóa entry cũ và không tự hủy đơn hàng.
4. **Trường dữ liệu:** `sales_recognition_requests` (`order_id`, `requested_by`, `requested_at`, `proposed_amount`, `policy_basis`, `status`, `note`), `sales_recognition_entries` (`order_id`, `entry_no`, `recognition_date`, `policy_basis`, `recognized_amount`, `approved_by`, `idempotency_key`, `status`), `sales_recognition_allocations` (`entry_id`, `user_id`, `department_id`, `role_in_deal`, `share_percent`, `allocated_amount`), `sales_recognition_reversals` (`original_entry_id`, `source_type`, `source_id`, `reversal_date`, `reversal_amount`, `reason`, `created_by`, `idempotency_key`).
5. **Database relationships:** `SalesRecognitionEntry` belongsTo `Order`; hasMany `SalesRecognitionAllocation`, `SalesRecognitionReversal`.
6. **Routes:** `/sales-recognitions`, `/orders/{order}/sales-recognition/request`, `/orders/{order}/sales-recognition/approve`, `/orders/{order}/sales-recognition/reject`, `/orders/{order}/sales-recognition/cancel` *(Đã triển khai Phase 7)*.
7. **Controllers:** `SalesRecognitionController`.
8. **Services:** `SalesRecognitionCalculator`, `SalesAllocationSplitter`, `SalesRecognitionService`.
9. **Actions:** `RequestSalesRecognitionAction`, `ApproveSalesRecognitionAction`, `RejectSalesRecognitionAction`, `CancelSalesRecognitionAction`, `ReverseSalesOnReturnAction`.
10. **Jobs:** `ReconcileSalesRecognitionJob`.
11. **Events:** `SalesRecognitionRequested`, `SalesRecognized`, `SalesRecognitionRejected`, `SalesRecognitionCancelled`.
12. **Listeners:** `RecalculateTargetMeasurementsListener`, `LockOrderFieldsOnSalesRecognitionListener`.
13. **State Machine:** `orders.sales_status`: `draft` -> `requested` -> `recorded` | `rejected`; `recorded` -> `cancellation_requested` -> `cancelled`.
14. **Frontend components:** Tab Doanh Số trong Chi tiết Đơn hàng, Modal Chia Tỷ Lệ Doanh Số (tự cân bằng tổng = 100%), Nút thao tác hàng loạt trên Danh sách Đơn hàng.
15. **Validation:** `SUM(allocations.share_percent) = 100%` và `SUM(allocations.allocated_amount) = recognized_amount`; kiểm tra `idempotency_key` chống ghi 2 lần.
16. **Công thức:** `net_sales = SUM(entries.recognized_amount) - SUM(reversals.reversal_amount)`.
17. **Module phụ thuộc:** `ORDER`, `PRODUCT`, `SALES_RETURN`, `TARGET`, `REPORT`, `APPROVAL`, `AUDIT`.
18. **Edge cases:** Chia doanh số cho 3 người tỷ lệ 33.33% / 33.33% / 33.34% với số tiền lẻ 10.000.001đ phải cân bằng phần lẻ đến đúng 1đ; đơn hàng vừa có hàng tính DS vừa có hàng không tính DS.
19. **Test cases:** `SalesRecognitionTest` (`TC-SR-01..10`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 7)`.
21. **Các vấn đề đã biết:** Cần lưu rõ `policy_basis` (`pre_tax` hay `post_tax`) trên từng `entry` để khi trả hàng về sau tính giảm trừ khớp chính sách lúc ghi sổ.
