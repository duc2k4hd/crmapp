# Hệ Thống Thiết Kế Giao Diện (`DESIGN_SYSTEM.md`)

Thiết kế tuân thủ phong cách **Enterprise SaaS mật độ thông tin cao, sạch sẽ, trực diện**, lấy chuẩn từ giao diện định hướng của dự án (Desktop List View & Customer 360) và tối ưu tốc độ thao tác thực tế.

---

## 1. Bảng Màu Chính Thức (Light Mode Mặc Định)
```css
:root {
    --color-background: #FFFFFF;
    --color-surface: #F8FAFC;
    --color-text: #0F172A;
    --color-text-secondary: #64748B;
    --color-primary: #2563EB;
    --color-primary-light: #3B82F6;
    --color-accent: #38BDF8;
    --color-border: #E2E8F0;
    --color-success: #16A34A;
    --color-warning: #D97706;
    --color-danger: #DC2626;
}
```
- **Quy tắc trạng thái:** Màu chỉ bổ trợ ý nghĩa, luôn đi kèm nhãn chữ rõ ràng (VD: `Đang giao dịch` xanh lá, `Cần chăm sóc` cam, `Khách mới` xám/xanh dương nhạt, `Quá hạn` đỏ).

---

## 2. Typography & Định Dạng Số
- **Font:** `Be Vietnam Pro` hoặc `Inter` (self-hosted trong `/public/assets/fonts/`).
- **Kích thước:**
  - Nội dung Desktop: `13px`–`14px`
  - Nội dung Mobile: `14px`–`16px`
  - Tiêu đề trang (`h1`): `18px`–`22px` (`font-semibold`)
  - Tiêu đề section: `14px`–`16px`
  - Metadata / Breadcrumb / Caption: `11px`–`13px`
- **Số liệu & Tiền tệ:** Bắt buộc `font-variant-numeric: tabular-nums`, cột số lượng/đơn giá/thành tiền/công nợ luôn **căn phải** (`text-right`), định dạng `1.000.000 ₫`.

---

## 3. Kích Thước & Khoảng Cách (Spacing & Layout Tokens)
- **Gap chuẩn:** `4px`, `8px`, `12px`, `16px`.
- **Padding nút / input / cell:** `6px`–`12px`.
- **Border radius:** `4px`–`6px` (tối đa `8px` cho modal/card). Không dùng viền bo tròn quá mức hay shadow dày.
- **Sidebar Desktop:** Mở rộng `210px`–`230px`, thu gọn `48px`–`56px`, chia nhóm chức năng thu gọn được.
- **Topbar:** Cao `48px`–`56px`, chứa Breadcrumb, ô Global Search (`Ctrl+K`), nút Quick Create (`+`), Notification, User menu.
- **Row Data Table:** Cao `34px`–`44px`, sticky header, viền mảnh `1px solid #E2E8F0`, hover row nền `#F8FAFC`.
- **Mobile Touch Target:** Tối thiểu `44x44px` cho nút thao tác chính.

---

## 4. Các Thành Phần Chuẩn (Component Inventory)
1. **Application Shell:** Sidebar nhóm phân hệ + Topbar + Content Area gọn.
2. **Page Header & Quick Filter Tabs:** Tiêu đề + tổng số bản ghi (VD: `1.248 khách hàng`), nút Primary (`+ Khách Hàng`), dải tab trạng thái nhanh (`Tất Cả`, `Khách Hàng Mới`, `Đang Chăm Sóc`, `Có Công Nợ`).
3. **Table Toolbar:** Tìm kiếm nhanh (`Tìm mã, tên, điện thoại, MST...`), nút `Bộ Lọc`, `Cột`, `Xuất Excel`, menu `...` (Thao tác hàng loạt / Import).
4. **Customer 360 Header & KPI Strip:** Avatar chữ cái viết tắt (VD: `AP`), tên + loại/mã, nhóm nút hành động nhanh (`Gọi Điện`, `Email`, `+ Báo Giá`, `+ Đơn Hàng`), dải 4 ô chỉ số gọn (`Doanh số`, `Thực thu`, `Công nợ`, `Đơn hàng`), dải Tabs nội dung (`Tổng Quan`, `Liên Hệ`, `Cơ Hội`, `Báo Giá`, `Đơn Hàng`, `Công Nợ`, `Hoạt Động`, `Tài Liệu`), chia 2 cột `Thông Tin` + `Hoạt Động Gần Đây` Timeline.
5. **Iconography:** Duy nhất **Lucide Icons** (không dùng emoji thay icon, không trộn nhiều bộ icon).

---

## 5. Danh Sách Tuyệt Đối Tránh
- Gradient trang trí, glassmorphism, shadow đậm, card khổng lồ hoặc card lồng card.
- Padding `24px`–`40px` gây lãng phí không gian màn hình làm việc.
- Hero section, banner chào hỏi hay animation làm chậm thao tác nhập liệu.
