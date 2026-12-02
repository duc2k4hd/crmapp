# Quy Tắc Tính Tiền & Pricing Engine (`PRICING_RULES.md`)

- **Phiên bản công thức hiện hành:** `v1` (`calculation_version = 'v1'`)
- **Quy tắc số học:** Sử dụng `bcmath` (scale trung gian = 6, làm tròn VND cuối bước về 0 chữ số thập phân `HALF_UP`, ngoại tệ theo cấu hình `currencies.decimal_places`). Tuyệt đối cấm `float` / `double`.

---

## 1. Precision Quy Định
- Số lượng (`quantity`): 4 chữ số thập phân (VD: `1.5000`, `10.0000`).
- Đơn giá (`unit_price`): 2 chữ số thập phân (VND hỗ trợ 0 hoặc 2 theo cấu hình; mặc định làm tròn thành tiền về đồng).
- Tỷ lệ chiết khấu & Thuế suất (`discount_rate`, `tax_rate`): 4 chữ số thập phân (VD: `10.0000` tương ứng 10%).
- Tỷ giá (`exchange_rate`): 6 chữ số thập phân.

---

## 2. Hai Chế Độ Giá (Price Tax Mode)

### Chế độ A — Giá Chưa Bao Gồm Thuế (`tax_inclusive = false`, mặc định)
1. `line_gross = round(quantity * unit_price)`
2. `line_discount`:
   - Nếu chiết khấu %: `round(line_gross * discount_rate / 100)`
   - Nếu chiết khấu tiền: `min(discount_amount, line_gross)` *(không để dòng âm)*
3. `line_pre_tax_after_line_discount = line_gross - line_discount`
4. Phân bổ chiết khấu toàn đơn (nếu có, xem mục 3): `allocated_order_discount`
5. `line_net_pre_tax = line_pre_tax_after_line_discount - allocated_order_discount`
6. `line_tax = (tax_exempt ? 0 : round(line_net_pre_tax * tax_rate / 100))`
7. `line_total = line_net_pre_tax + line_tax`

### Chế độ B — Giá Đã Bao Gồm Thuế (`tax_inclusive = true`)
1. `line_gross_incl = round(quantity * unit_price)`
2. `line_discount_incl` (trên giá đã gồm thuế hoặc quy đổi trước thuế theo chính sách chứng từ)
3. `line_total = line_gross_incl - line_discount_incl - allocated_order_discount_incl`
4. `line_net_pre_tax = round(line_total / (1 + tax_rate / 100))`
5. `line_tax = line_total - line_net_pre_tax`

### Hàng Tặng / Hàng Không Chịu Thuế
- **Hàng tặng (`is_gift = true`):** `unit_price = 0`, `line_total = 0` trên chứng từ bán (trừ khi quy định xuất hóa đơn hàng khuyến mại tính giá vốn/giá tính thuế riêng được cấu hình rõ). Vẫn trừ tồn kho thực tế nếu là hàng vật lý.
- **Không chịu thuế (`tax_type = exempt`):** `tax_rate = 0`, `line_tax = 0`.

---

## 3. Phân Bổ Chiết Khấu Toàn Đơn & Xử Lý Phần Lẻ
Khi có `order_discount_amount > 0`:
1. Lọc các dòng đủ điều kiện chịu chiết khấu (`is_gift = false`, `line_eligible_base > 0`).
2. Tính `total_eligible_base = sum(line_eligible_base)`. Ràng buộc: `order_discount_amount <= total_eligible_base`.
3. Với mỗi dòng `i`: `raw_share_i = floor(order_discount_amount * line_eligible_base_i / total_eligible_base)`.
4. Tính `remainder = order_discount_amount - sum(raw_share_i)`.
5. Phân bổ phần dư `remainder` (mỗi dòng +1 đơn vị nhỏ nhất) theo thứ tự giá trị phần dư thập phân lớn nhất (Largest Remainder Method) để đảm bảo **tổng các dòng được phân bổ = chính xác `order_discount_amount`**, không lệch 1 đồng.

---

## 4. Price Resolution Service (Thứ Tự Ưu Tiên Chính Sách Giá)
Khi người dùng chọn hàng hóa trên Báo giá / Đơn hàng:
1. Lọc các `price_policies` đang `active`, nằm trong khoảng `[valid_from, valid_to]`, khớp tiền tệ và ĐVT.
2. Khớp phạm vi khách hàng (Khách hàng cụ thể -> Nhóm khách hàng -> Tất cả) và phạm vi hàng hóa (Sản phẩm cụ thể -> Nhóm hàng -> Tất cả), đồng thời thỏa `min_quantity`.
3. Sắp xếp theo `priority ASC` (số nhỏ hơn ưu tiên cao hơn — tương đồng quy tắc MISA đã xác minh); nếu cùng `priority`, lấy mức `unit_price ASC` (giá có lợi hơn cho khách) hoặc theo cấu hình ưu tiên khách hàng cụ thể.
4. Nếu `unit_price` sau chỉnh sửa < `product.floor_price`: đánh dấu cờ `below_floor_price = true` để cảnh báo hoặc kích hoạt quy trình phê duyệt.
5. Trả về: `unit_price`, `applied_policy_id`, `applied_policy_version`, `resolution_reason` (hiển thị cho người dùng biết lý do áp giá).

---

## 5. Tính Lại Phía Server
- Frontend chỉ tính preview tức thời cho UX.
- Backend **luôn bỏ qua** các trường tổng tiền gửi từ request, tự chạy lại `PricingEngine::calculate(...)` từ `quantity`, `unit_price`, `discount`, `tax_rate`, `shipping_fee` và lưu kết quả chính thức kèm `calculation_version`.
