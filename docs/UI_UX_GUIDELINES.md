# Hướng Dẫn Giao Diện Desktop & Mobile (`UI_UX_GUIDELINES.md`)

## 1. Quy Tắc Thiết Kế Desktop
- **Danh sách (List View):** Luôn dùng Shared Data Table hỗ trợ phân trang server-side, sắp xếp, lọc nâng cao, ghim cột trái/phải, ẩn/hiện/resize cột, đổi thứ tự cột, Saved Views, tổng hợp chân bảng, double-click hoặc mở Detail Drawer không mất ngữ cảnh lọc.
- **Chi tiết (Detail View / 360):** Header cố định thao tác chính -> KPI summary gọn -> Tabs dữ liệu liên quan -> Timeline + Detail panel.
- **Nhập liệu Báo giá / Đơn hàng:** Hỗ trợ chọn sản phẩm server-side theo SKU/Tên/Model/Hãng, chỉnh sửa inline (số lượng, đơn giá, CK%), kéo thả thứ tự dòng, nhân bản dòng, paste nhiều dòng trực tiếp từ Excel mà không giật lag.

---

## 2. Quy Tắc Thiết Kế Mobile & Tablet (Native-like Experience)
- **Bottom Navigation (5 mục):** `Tổng Quan`, `Khách Hàng`, `Thêm (+)`, `Công Việc`, `Thêm Nữa`.
- **Quick Create (`+`):** Mở Action Sheet tạo nhanh: Tiềm năng, Khách hàng, Liên hệ, Cơ hội, Báo giá, Đơn hàng, Nhiệm vụ, Cuộc gọi.
- **Chuyển đổi Bảng -> Card danh sách gọn:** Không nhồi bảng 20 cột vào màn hình `< 768px`. Mỗi item hiển thị 3–4 thông tin cốt lõi nhất, chạm vào mở chi tiết.
- **Bộ lọc & Chọn đối tượng:** Dùng **Bottom Sheet** cho Bộ lọc và Chọn Khách hàng/Liên hệ.
- **Form Báo giá / Đơn hàng trên Mobile:**
  - Dùng **Full-screen Dialog** chia section: Thông Tin Chung, Hàng Hóa, Chiết Khấu & Thuế, Điều Khoản, Tổng Thanh Toán.
  - Chọn hàng hóa mở **Full-screen Selector** có thanh tìm kiếm tức thời.
  - Thanh Sticky Action Bar dưới cùng hiển thị Tổng thanh toán + nút Lưu (tính toán `safe-area-inset-bottom`, không bị Bottom Nav hay bàn phím ảo che khuất).
  - Không làm mất dữ liệu đang nhập khi mở selector hoặc chuyển tab.

---

## 3. Breakpoints Kiểm Thử Bắt Buộc
- Mobile: `320px`, `360px`, `375px`, `390px`, `414px`
- Tablet: `768px`, `1024px`
- Desktop: `1280px`, `1440px`, `1920px`
- Bất biến: **0px horizontal overflow** toàn trang trên mọi độ phân giải trên.
