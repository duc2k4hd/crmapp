# Context Phân Hệ: Thanh Toán & Thực Thu (`PAYMENT_CONTEXT.md`)

1. **Mục tiêu:** Quản lý chính xác các khoản tiền khách hàng thanh toán (tiền mặt, chuyển khoản, đặt cọc, thanh toán trước, từng phần, đa đơn) và phân bổ chính xác đến từng đơn hàng/khoản phải thu.
2. **Phạm vi chức năng:** Ghi nhận phiếu thu, xác minh thực thu, phân bổ 1 phiếu thu cho nhiều đơn/khoản phải thu qua `payment_allocations`, quản lý tiền trả trước chưa phân bổ (`unallocated_amount`), hoàn tiền (`refunds`), bù trừ công nợ.
3. **Nghiệp vụ:** Không coi ảnh chụp chuyển khoản là đã xác nhận thực thu (phải qua bước `verified`). Không cộng trùng tổng số tiền của 1 phiếu thu vào nhiều đơn hàng. Không coi tiền đặt cọc là doanh thu/doanh số khi chưa đạt điều kiện ghi nhận.
4. **Trường dữ liệu:** `payments` (`code`, `customer_id`, `payment_date`, `accounting_date`, `amount`, `allocated_amount`, `unallocated_amount`, `currency_code`, `exchange_rate`, `payment_method` [cash/bank_transfer/card/offset], `bank_account_id`, `bank_reference`, `payment_kind` [deposit/advance/settlement], `status`, `confirmation_source`, `owner_id`, `verified_by`, `verified_at`, `notes`, `version`), `payment_allocations` (`payment_id`, `receivable_id`, `order_id`, `allocated_amount`), `refunds`.
5. **Database relationships:** `Payment` belongsTo `Customer`; hasMany `PaymentAllocation`, `Refund`; morphMany `Attachment`.
6. **Routes:** `/payments`, `/payments/{id}/verify`, `/payments/{id}/allocate` *(Kế hoạch Phase 9)*.
7. **Controllers:** `PaymentController`, `PaymentAllocationController`.
8. **Services:** `PaymentAllocationService`.
9. **Actions:** `CreatePaymentAction`, `VerifyPaymentAction`, `AllocatePaymentAction`, `CreateRefundAction`.
10. **Jobs:** `ReconcilePaymentsJob`.
11. **Events:** `PaymentVerified`, `PaymentAllocated`, `RefundIssued`.
12. **Listeners:** `UpdateReceivableBalanceListener`, `UpdateOrderPaymentStatusListener`.
13. **State Machine:** `draft` -> `pending_verification` -> `verified` -> `cancelled` | `reversed`.
14. **Frontend components:** Form Phiếu thu kèm bảng Phân bổ tự động/thủ công cho các đơn hàng đang nợ của khách hàng, Tab Thực thu trên Customer 360 & Đơn hàng.
15. **Validation:** `amount > 0`; `SUM(allocations.allocated_amount) <= payment.amount` (trong `lockForUpdate()`); `bank_reference` cảnh báo trùng nếu nhập lặp mã giao dịch.
16. **Công thức:** `unallocated_amount = amount - SUM(payment_allocations.allocated_amount)`.
17. **Module phụ thuộc:** `CUSTOMER`, `ORDER`, `RECEIVABLE`, `SALES_RETURN`, `AUDIT`.
18. **Edge cases:** Khách chuyển 20tr trả đơn A 12tr, đơn B 5tr, còn 3tr treo trả trước -> sau đó tạo đơn C dùng 3tr này phân bổ vào; thanh toán trước khi giao hàng.
19. **Test cases:** `FinanceInvoicePaymentReceivableTest` (`TC-PAY-01..09`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 9)`.
21. **Các vấn đề đã biết:** File ảnh ủy nhiệm chi lưu tại `/storage/app/public/protected/payments/`.
