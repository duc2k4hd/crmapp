# Quy Tắc Tài Chính, Thanh Toán, Công Nợ & Trả Hàng (`FINANCIAL_RULES.md`)

## 1. Phân Biệt Rạch Ròi Các Khái Niệm
1. **Giá trị đơn hàng (`order_total`):** Tổng giá trị thanh toán trên đơn hàng (gồm thuế, phí giao hàng, sau chiết khấu).
2. **Doanh số (`sales_amount`):** Giá trị ghi nhận hiệu quả bán hàng theo `SALES_RECOGNITION_RULES.md`.
3. **Doanh thu (`accounting_revenue`):** Giá trị theo chứng từ hóa đơn / xác nhận kế toán.
4. **Thực thu (`collected_amount`):** Tiền khách hàng đã thực sự thanh toán và được xác nhận hợp lệ (không tính ảnh chuyển khoản chưa xác minh).
5. **Công nợ phải thu (`receivable_balance`):** Nghĩa vụ thanh toán còn lại của khách hàng.

---

## 2. Chính Sách Ghi Nhận Khoản Phải Thu (Source of Receivable)
Cấu hình nhất quán trong Settings (`receivable_recognition_mode`), mặc định khi CRM hoạt động độc lập là **`on_confirmed_order`** (hoặc chuyển sang `on_issued_invoice` nếu tích hợp hóa đơn/kế toán làm nguồn phải thu):
- **Bất biến:** Tuyệt đối **không** sinh khoản phải thu từ cả Đơn hàng và Hóa đơn cùng lúc gây đếm trùng công nợ 2 lần. Mỗi chứng từ nguồn (`source_type`, `source_id`) chỉ có tối đa 1 bản ghi gốc trong `receivables` (unique constraint).

### Công thức công nợ
$$\text{Còn phải thu} = \text{Số tiền gốc} + \text{Điều chỉnh tăng} - \text{Điều chỉnh giảm} - \text{Thanh toán đã phân bổ hợp lệ}$$

- Tiền khách trả trước / đặt cọc chưa gắn vào đơn hoặc phần dư sau khi thanh toán hết các đơn nằm ở `payments.unallocated_amount`, hiển thị tách riêng trên báo cáo công nợ (không tự động trừ khống công nợ khi chưa có bút toán/bản ghi phân bổ hoặc bù trừ).

---

## 3. Phân Bổ Thanh Toán (`payment_allocations`)
- Một phiếu thu (`payments`) có `amount`, `allocated_amount`, `unallocated_amount = amount - allocated_amount`.
- Ràng buộc với khóa dòng (`lockForUpdate()`):
  - `sum(allocations.amount) <= payment.amount`
  - `allocated_to_receivable <= receivable.remaining_balance` (nếu dư thì phần dư giữ tại `unallocated_amount` hoặc ghi nhận `overpaid` theo lựa chọn rõ ràng).
- Chỉ các phiếu thu ở trạng thái `verified` / `confirmed` mới làm giảm `receivable.remaining_balance` và tính vào **Thực thu**.

---

## 4. Quy Tắc Trả Lại Hàng Bán (`sales_returns`)
- Chỉ trả từ đơn hàng hợp lệ (đã xác nhận/đã giao/đã ghi doanh số tùy loại trả hàng) với `return_qty <= delivered_qty - already_returned_qty` (hoặc `ordered_qty - already_returned_qty` nếu trả/hủy trước giao theo chính sách).
- Giá trị trả lại tính trên **đơn giá, chiết khấu dòng, chiết khấu phân bổ toàn đơn và thuế suất lịch sử** của dòng đơn gốc:
  - Phân bổ phần lẻ trả từng phần dùng `floor` + xử lý dòng trả cuối để tổng giá trị trả nhiều lần không vượt tổng giá trị dòng gốc.
- **Tách bước:**
  1. `approved`: Chấp nhận đề nghị trả.
  2. `received` + `inspected`: Nhận hàng vật lý -> Nếu đạt chuẩn nhập kho bán được; nếu lỗi nhập kho hàng lỗi (`quarantine/damaged`).
  3. `financial_adjusted`: Sinh `sales_recognition_reversals`, sinh `receivable_adjustments` (giảm phải thu) hoặc `refunds` / tăng số dư trả trước cho khách hàng.

---

## 5. Phân Nhóm Tuổi Nợ Mặc Định
Dựa trên `overdue_days = max(0, reference_date - due_date)` của các khoản phải thu còn số dư `> 0`:
- Chưa đến hạn (`due_date >= reference_date`)
- Quá hạn 1–30 ngày
- Quá hạn 31–60 ngày
- Quá hạn 61–90 ngày
- Quá hạn trên 90 ngày
*(Các mốc ngày cấu hình được trong Settings).*
