# Công Thức Báo Cáo & Chỉ Tiêu KPI (`REPORT_FORMULAS.md`)

Mọi biểu đồ trên Dashboard, chỉ số Customer 360, KPI Mục tiêu và 8 nhóm Báo cáo phải sử dụng chính xác định nghĩa bên dưới. Tổng số liệu trên báo cáo bắt buộc khớp 100% khi drill-down về danh sách bản ghi nguồn.

---

## 1. Báo Cáo Doanh Số, Thực Thu & Công Nợ

| Chỉ tiêu | Nguồn dữ liệu | Trạng thái tính | Trạng thái loại trừ | Trường ngày | Công thức | Chống đếm trùng |
|---|---|---|---|---|---|---|
| **Doanh số ghi nhận ròng** | `sales_recognition_entries` + `sales_recognition_reversals` | Entry `active` | Đơn hủy doanh số (đã có reversal bù trừ) | `recognition_date` / `reversal_date` | `SUM(entries.amount) - SUM(reversals.amount)` | Mỗi đơn hàng chỉ ghi nhận 1 entry hiệu lực tại 1 thời điểm |
| **Giá trị đơn hàng** | `orders` (sau trừ trả hàng nếu xem ròng) | `order_status IN (confirmed, processing, completed)` | `draft`, `cancelled` | `order_date` | `SUM(orders.total_amount)` | Group by `orders.id` |
| **Thực thu** | `payments` / `payment_allocations` | `payments.status = verified` | `pending`, `cancelled`, `rejected` | `payments.payment_date` | `SUM(payments.amount)` (theo khách hàng) hoặc `SUM(payment_allocations.amount)` (theo đơn hàng) | Dùng `payment_allocations` khi tính theo đơn; không cộng tổng phiếu thu vào nhiều đơn |
| **Còn phải thu (Công nợ hiện tại)** | `receivables` | `status != cancelled` | `cancelled` | `issue_date` / `due_date` | `SUM(original_amount + increase_adj - decrease_adj - allocated_paid)` | Unique `(source_type, source_id)` |
| **Công nợ quá hạn** | `receivables` | `balance > 0 AND due_date < CURRENT_DATE` | `balance = 0`, `cancelled` | `due_date` | `SUM(balance)` | Không tách mất bản ghi thanh toán một phần |
| **Còn phải thu đầu kỳ** *(đối chiếu MISA)* | `receivables` / `orders` & `payments` & `sales_returns` | Chứng từ xác nhận trước `from_date` | `draft`, `cancelled` | `< from_date` | `Giá trị phải thu kỳ trước - Thực thu kỳ trước - Giá trị trả lại/giảm trừ kỳ trước` | Đối chiếu 1-1 với sổ cái phải thu |

---

## 2. Báo Cáo Cơ Hội & Pipeline

- **Giá trị Pipeline (Đang mở):** `SUM(opportunities.official_value)` với `status = 'open'`. *(Loại trừ cơ hội `won`/`lost`)*.
- **Doanh số kỳ vọng (Weighted Forecast):** `SUM(opportunities.official_value * opportunities.win_probability / 100)` với `status = 'open'`.
- **Tỷ lệ thắng cơ hội (%):**
  $$\text{Win Rate} = \frac{\text{Số cơ hội } status = \text{won}}{\text{Số cơ hội } status \in \{\text{won}, \text{lost}\}} \times 100\%$$
  *(Không đưa cơ hội `open` vào mẫu số; nếu mẫu số = 0 trả về `0%`).*
- **Thời gian bán hàng trung bình:** `AVG(DATEDIFF(closed_at, created_at))` với `status = 'won'`.

---

## 3. Báo Cáo Tiềm Năng & Báo Giá

- **Tỷ lệ chuyển đổi Tiềm năng (%):** `COUNT(DISTINCT converted_leads) / COUNT(DISTINCT all_leads_in_period) * 100%` (trả `0%` nếu mẫu số = 0).
- **Tỷ lệ chuyển đổi Báo giá sang Đơn hàng (%):** `COUNT(DISTINCT quotations có ít nhất 1 order không cancelled) / COUNT(DISTINCT quotations đã gửi trong kỳ) * 100%`. *(Tính theo báo giá duy nhất, không đếm số lượng đơn hàng được tách từ một báo giá)*.

---

## 4. Báo Cáo Khách Hàng & RFM

- **Số khách hàng mua hàng:** `COUNT(DISTINCT orders.customer_id)` với `orders.order_status != 'cancelled'` (không đếm số lượng đơn thành số khách hàng).
- **RFM (chỉ kích hoạt khi khách có ít nhất 1 đơn hợp lệ):**
  - **R (Recency):** Số ngày từ `last_order_date` đến ngày phân tích.
  - **F (Frequency):** Số đơn hàng hợp lệ trong kỳ phân tích (`COUNT(DISTINCT orders.id)`).
  - **M (Monetary):** Tổng giá trị mua ròng hoặc thực thu trong kỳ (tách rõ cấu hình theo đơn ròng hay thực thu).

---

## 5. Báo Cáo Marketing & KPI

- **CPL (Cost Per Lead):** `actual_cost / COUNT(DISTINCT leads_from_campaign)` (nếu mẫu số = 0 -> `null`/`N/A`).
- **CPA (Cost Per Acquisition):** `actual_cost / COUNT(DISTINCT converted_customers_from_campaign)`.
- **ROI (%):** `((Doanh số ghi nhận ròng từ chiến dịch - Chi phí thực tế) / Chi phí thực tế) * 100%`. *(Mỗi đơn hàng chỉ gắn attribution theo 1 mô hình duy nhất, mặc định First-touch hoặc Last-touch cấu hình, không cộng 100% cho nhiều chiến dịch)*.
- **Tỷ lệ hoàn thành KPI (%):** `(Kết quả hợp lệ / Mục tiêu) * 100%` (nếu Mục tiêu = 0 trả `0%` hoặc `N/A`).

---

## 6. Xử Lý Đa Tiền Tệ
- Mọi báo cáo tổng hợp quy đổi về **VND** theo `exchange_rate` đã snapshot tại thời điểm phát sinh chứng từ (`base_amount = foreign_amount * exchange_rate`).
