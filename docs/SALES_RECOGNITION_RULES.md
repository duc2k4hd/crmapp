# Quy Tắc Ghi Nhận Doanh Số (`SALES_RECOGNITION_RULES.md`)

## 1. Nguyên Tắc Cốt Lõi
- Doanh số bán hàng là chỉ tiêu quản trị CRM & tính KPI kinh doanh, độc lập với doanh thu kế toán và thực thu tiền mặt.
- Mọi thay đổi doanh số phải ghi vào **Sales Recognition Ledger**:
  - `sales_recognition_requests`: Đề nghị ghi doanh số.
  - `sales_recognition_entries`: Bút toán ghi nhận doanh số chính thức.
  - `sales_recognition_allocations`: Chi tiết phân bổ doanh số cho từng nhân sự/nhóm.
  - `sales_recognition_reversals`: Bút toán điều chỉnh giảm / hủy doanh số / giảm do trả lại hàng bán.
- **Không sửa/xóa bản ghi ledger đã ghi.** Mọi điều chỉnh hoặc hủy đều tạo bút toán `reversal` tham chiếu `original_entry_id` kèm `idempotency_key`.

---

## 2. Chính Sách Tính Giá Trị Ghi Nhận Doanh Số
Cấu hình tại `Settings > Bán Hàng > Quy trình ghi doanh số`:
- `recognition_basis`:
  - `pre_tax` (Trước thuế — sau chiết khấu): Lấy tổng `line_net_pre_tax` của các dòng hàng có `is_sales_recognized = true`.
  - `post_tax` (Sau thuế): Lấy tổng `line_total` của các dòng hàng có `is_sales_recognized = true`.
- Có thể cấu hình trừ hoặc không trừ phí giao hàng / chi phí đơn hàng khỏi doanh số (mặc định không tính phí vận chuyển thu hộ vào doanh số hàng hóa).
- Sản phẩm đánh dấu `is_sales_recognized = false` (ví dụ: dịch vụ lắp đặt nội bộ, hàng tặng `is_gift = true`) có doanh số = `0`.

---

## 3. Quy Trình & Chuyển Trạng Thái
1. **Đề nghị ghi doanh số (`RequestSalesRecognitionAction`):**
   - Điều kiện: `orders.order_status != cancelled` và `orders.sales_status IN (draft, rejected)`.
   - Khóa thông tin chung đơn hàng theo cấu hình; chuyển `sales_status = requested`.
2. **Ghi doanh số (`ApproveSalesRecognitionAction`):**
   - Điều kiện: `orders.sales_status = requested`.
   - Sinh `sales_recognition_entries` + `sales_recognition_allocations` (tổng số tiền phân bổ phải bằng chính xác `recognized_amount`, xử lý phần lẻ theo quy tắc Largest Remainder).
   - Lưu `recognition_date` (ngày ghi nhận doanh số để lên báo cáo & KPI).
   - Chuyển `orders.sales_status = recorded`.
3. **Từ chối ghi (`RejectSalesRecognitionAction`):**
   - Điều kiện: `sales_status = requested` -> chuyển `rejected` kèm lý do.
4. **Hủy doanh số (`CancelSalesRecognitionAction`):**
   - Điều kiện: `sales_status = recorded` -> sinh `sales_recognition_reversals` toàn phần với số tiền âm đối ứng, chuyển `sales_status = cancelled` (lưu ý: hủy doanh số **không** tự động hủy đơn hàng).
5. **Giảm doanh số do Trả lại hàng bán:**
   - Khi phiếu trả hàng hoàn tất bước điều chỉnh tài chính, tự động sinh `sales_recognition_reversals` tương ứng số tiền trước thuế (hoặc sau thuế tùy `recognition_basis` lúc ghi nhận đơn gốc) của số lượng hàng trả.
