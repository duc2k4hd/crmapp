# Thiết Kế Máy Trạng Thái (State Machines)

Mọi chuyển đổi trạng thái phải đi qua lớp Action chuyên trách, kiểm tra bảng chuyển đổi hợp lệ bên dưới và ghi nhận `audit_logs` (cùng lịch sử riêng nếu có). Không cho phép cập nhật cột trạng thái trực tiếp từ request.

---

## 1. Ao Cơ Hội (`lead_pools.status`)
- **Trạng thái:** `new` (Mới), `pending` (Chờ xử lý), `claimed` (Đã tiếp nhận), `processing` (Đang xử lý), `converted` (Đã chuyển đổi), `cancelled` (Đã hủy).
- **Chuyển đổi hợp lệ:**
  - `new` -> `pending` | `claimed` | `cancelled`
  - `pending` -> `claimed` | `cancelled`
  - `claimed` -> `processing` | `converted` | `cancelled`
  - `processing` -> `converted` | `cancelled`
  - `converted` -> *(trạng thái cuối, chỉ đọc)*
  - `cancelled` -> `pending` *(chỉ khi mở lại có lý do)*

## 2. Tiềm Năng (`leads.status`)
- **Trạng thái mặc định (cấu hình được danh mục, nhưng giữ mapping nhóm nghiệp vụ):** `uncontacted` (Chưa tiếp cận), `contacting` (Đang liên hệ), `contacted` (Đã liên hệ), `qualified_need` (Có nhu cầu), `consulting` (Đang tư vấn), `qualified` (Đủ điều kiện), `no_need` (Chưa có nhu cầu), `unqualified` (Không phù hợp), `converted` (Đã chuyển đổi).
- **Quy tắc bất biến:** Khi `converted`, khóa chỉnh sửa chuyển đổi tiếp; không thể chuyển ngược từ `converted` về trạng thái chăm sóc.

## 3. Cơ Hội (`opportunities.status` & `stage_id`)
- **Trạng thái đóng/mở:** `open` (Đang mở), `won` (Thắng), `lost` (Thua).
- **Quy tắc:**
  - Kéo thả `stage_id` chỉ thực hiện khi `status = open`, kiểm tra đủ trường bắt buộc & checklist của giai đoạn đích, ghi `opportunity_stage_histories` (tính thời gian lưu ở giai đoạn cũ).
  - Chuyển sang `won` bắt buộc chọn lý do thắng (nếu cấu hình) và ghi nhận `closed_at`.
  - Chuyển sang `lost` bắt buộc nhập lý do thua (`lost_reason_id` / ghi chú).
  - Mở lại cơ hội đã `won`/`lost` chuyển về `open`, bắt buộc ghi lý do mở lại vào lịch sử.

## 4. Báo Giá (`quotations`) — Tách 3 Nhóm Trạng Thái
1. **`lifecycle_status`:** `draft` (Nháp) -> `sent` (Đã gửi khách) -> `negotiating` (Đang đàm phán) -> `accepted` (Khách chấp nhận) | `rejected_by_customer` (Khách từ chối) | `expired` (Hết hiệu lực) | `cancelled` (Đã hủy).
2. **`approval_status`:** `not_required`, `not_submitted`, `pending`, `approved`, `rejected`, `withdrawn`.
3. **Quy tắc liên kết:**
   - Khi bật quy tắc duyệt báo giá: chỉ cho phép `sent` hoặc sinh Đơn hàng khi `approval_status = approved`.
   - Sửa nội dung báo giá đã `sent`/`accepted` tạo bản ghi `quotation_revisions` mới và reset `approval_status` nếu cần duyệt lại.

## 5. Đơn Hàng (`orders`) — 7 Trục Trạng Thái Độc Lập

| Trục trạng thái | Giá trị hợp lệ | Nguồn cập nhật |
|---|---|---|
| `order_status` | `draft`, `confirmed`, `processing`, `completed`, `cancelled` | Action xác nhận, xử lý, hoàn tất, hủy đơn |
| `approval_status` | `not_required`, `not_submitted`, `pending`, `approved`, `rejected`, `withdrawn` | Approval Engine |
| `sales_status` | `draft`, `requested`, `recorded`, `rejected`, `cancellation_requested`, `cancelled` | Sales Recognition Actions |
| `delivery_status` | `not_delivered`, `partially_delivered`, `delivered` | Projection từ `deliveries` & `order_lines.delivered_qty` |
| `invoice_status` | `not_invoiced`, `requested`, `partially_invoiced`, `invoiced` | Projection từ `invoice_requests` & `invoice_order_allocations` |
| `payment_status` | `unpaid`, `partially_paid`, `paid`, `overpaid` | Projection từ `receivables` & `payment_allocations` |
| `return_status` | `none`, `partially_returned`, `fully_returned` | Projection từ `sales_returns` đã xác nhận |

- **Ràng buộc chéo quan trọng:**
  - Không cho hủy đơn (`order_status = cancelled`) nếu đã có phiếu giao hàng `delivered`, hóa đơn đã phát hành hoặc thực thu chưa hoàn trả/xử lý.
  - Không cho đề nghị xuất hóa đơn (`invoice_status -> requested`) khi `sales_status = draft` hoặc `order_status = draft/cancelled`.
  - Đề nghị ghi doanh số (`sales_status -> requested`) chỉ hợp lệ từ `draft` hoặc `rejected`, và khi `order_status != cancelled`.
  - Ghi doanh số (`sales_status -> recorded`) chỉ hợp lệ từ `requested`.
  - Từ chối/Hủy ghi doanh số: từ `requested` -> `rejected`; từ `recorded` -> `cancellation_requested` -> `cancelled` (hoặc `rejected` theo quyền).

## 6. Phiếu Giao Hàng (`deliveries.status`)
- `draft` -> `pending_issue` (Chờ xuất kho) -> `issued` (Đã xuất kho — trừ tồn kho vật lý tại bước này) -> `in_transit` (Đang giao) -> `delivered` (Đã giao — cập nhật `order_lines.delivered_qty`) | `failed` (Giao thất bại) -> `returned` (Hoàn hàng về kho kiểm tra).
- `draft`/`pending_issue` -> `cancelled` (giải phóng giữ hàng nếu có).

## 7. Đề Nghị Trả Hàng (`sales_returns.status`)
- `draft` -> `pending_approval` -> `approved` | `rejected`
- `approved` -> `receiving` (Chờ nhận hàng) -> `inspecting` (Đang kiểm tra chất lượng) -> `completed` (Đã nhập kho + ghi giảm doanh số + điều chỉnh công nợ/hoàn tiền) | `cancelled`.

## 8. Ticket Hỗ Trợ (`support_tickets.status`)
- `new` -> `pending` -> `in_progress` <-> `waiting_customer` | `waiting_internal` -> `resolved` -> `closed` | `cancelled`.
- Hỗ trợ mở lại từ `resolved`/`closed` về `in_progress` (ghi nhận reopen count).
