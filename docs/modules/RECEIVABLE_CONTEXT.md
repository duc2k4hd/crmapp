# Context Phân Hệ: Công Nợ Khách Hàng (`RECEIVABLE_CONTEXT.md`)

1. **Mục tiêu:** Theo dõi chính xác khoản phải thu, tuổi nợ, hạn mức nợ và đối chiếu công nợ định kỳ với khách hàng mà không bao giờ đếm trùng chứng từ.
2. **Phạm vi chức năng:** Danh sách khoản phải thu, báo cáo tuổi nợ cấu hình được nhóm ngày, cảnh báo sắp đến hạn/quá hạn/vượt hạn mức nợ, điều chỉnh công nợ tăng/giảm có lý do, biên bản đối chiếu công nợ (Excel/PDF/Email).
3. **Nghiệp vụ:** Tuân thủ tuyệt đối [FINANCIAL_RULES.md](../FINANCIAL_RULES.md). Chính sách phát sinh công nợ thống nhất (một nguồn duy nhất cho toàn hệ thống — không vừa sinh từ đơn hàng vừa sinh từ hóa đơn). Vượt hạn mức nợ cảnh báo hoặc yêu cầu phê duyệt ngoại lệ, không khóa cứng toàn bộ nếu chính sách cho phép xin duyệt.
4. **Trường dữ liệu:** `receivables` (`code`, `customer_id`, `source_type`, `source_id`, `issue_date`, `due_date`, `original_amount`, `increase_adjusted_amount`, `decrease_adjusted_amount`, `allocated_paid_amount`, `remaining_balance`, `currency_code`, `status`, `version`), `receivable_adjustments` (`receivable_id`, `adjustment_type` [increase/decrease/return_offset/writeoff], `source_type`, `source_id`, `amount`, `reason`, `approved_by`, `adjusted_at`).
5. **Database relationships:** `Receivable` belongsTo `Customer`; morphTo `source` (`Order` hoặc `Invoice`); hasMany `ReceivableAdjustment`, `PaymentAllocation`.
6. **Routes:** `/receivables`, `/receivables/aging`, `/receivables/reconciliation` *(Kế hoạch Phase 9)*.
7. **Controllers:** `ReceivableController`, `ReceivableReconciliationController`.
8. **Services:** `DebtAgingService`, `ReceivableStatementService`, `CreditLimitGuardService`.
9. **Actions:** `CreateReceivableAction`, `AdjustReceivableAction`, `ReconcileReceivablesAction`.
10. **Jobs:** `CheckOverdueReceivablesJob`, `ReconcileReceivablesJob`.
11. **Events:** `ReceivableCreated`, `ReceivableOverdue`, `CreditLimitExceeded`.
12. **Listeners:** `NotifyOverdueReceivableListener`.
13. **State Machine:** `open` -> `partially_settled` -> `settled` | `overpaid` | `cancelled` (cờ `is_overdue` suy dẫn từ `remaining_balance > 0 AND due_date < CURRENT_DATE`, không ghi đè mất trạng thái thanh toán một phần).
14. **Frontend components:** Bảng Công nợ & Tuổi nợ (5 cột nhóm ngày), Modal Xuất Biên bản đối chiếu công nợ theo kỳ (Số dư đầu kỳ + Tăng - Giảm - Thực thu = Cuối kỳ).
15. **Validation:** Unique `(source_type, source_id)` với bản ghi chưa `cancelled`; `remaining_balance` luôn đồng bộ qua transaction.
16. **Công thức:** `remaining_balance = original_amount + increase_adjusted_amount - decrease_adjusted_amount - allocated_paid_amount`.
17. **Module phụ thuộc:** `CUSTOMER`, `ORDER`, `INVOICE`, `PAYMENT`, `SALES_RETURN`, `REPORT`, `NOTIFICATION`.
18. **Edge cases:** Thanh toán xong 100% sau đó khách trả lại 2 sản phẩm -> công nợ âm chuyển thành hoàn tiền hoặc số dư trả trước (`unallocated`); đối chiếu công nợ đầu kỳ khớp số dư cuối kỳ trước.
19. **Test cases:** `FinanceInvoicePaymentReceivableTest` (`TC-REC-01..09`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 9)`.
21. **Các vấn đề đã biết:** Chưa có.
