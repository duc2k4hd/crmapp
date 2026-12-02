# Danh Mục Chức Năng Tham Chiếu MISA AMIS CRM (MISA Feature Inventory)

- **Ngày kiểm tra:** 02/12/2026
- **Mục đích:** Liệt kê toàn diện các phân hệ, chức năng, màn hình, thao tác hàng loạt và quy trình nghiệp vụ của MISA AMIS CRM làm cơ sở đối chiếu xây dựng CRM App.

---

## Tổng Quan Nhóm Phân Hệ

| STT | Nhóm phân hệ | Phân hệ con | Ghi chú nguồn |
|---|---|---|---|
| 1 | Bàn làm việc & Cộng tác | Tổng quan (Dashboard), Hoạt động (Nhiệm vụ, Cuộc gọi, Lịch hẹn), Lịch, Thông báo, Trợ lý tổng hợp việc trong ngày | Đã xác minh tài liệu |
| 2 | Tiếp thị & Đầu phễu | Ao cơ hội, Chiến dịch, Tiềm năng, Webform/Nguồn tiếp nhận | Đã xác minh tài liệu |
| 3 | Dữ liệu Khách hàng | Khách hàng (Tổ chức & Cá nhân), Liên hệ, Địa chỉ, Kiểm tra & Gộp trùng | Đã xác minh tài liệu |
| 4 | Quản lý Bán hàng | Cơ hội (Pipeline/Kanban), Báo giá, Đơn hàng, Hợp đồng, Ghi nhận doanh số, Trả lại hàng bán | Đã xác minh tài liệu |
| 5 | Hàng hóa & Giá | Hàng hóa (Sản phẩm, Dịch vụ, Combo), Danh mục/ĐVT quy đổi, Chính sách giá, Khuyến mại | Đã xác minh tài liệu |
| 6 | Tài chính & Kho vận | Thực thu / Thanh toán, Công nợ, Đề nghị xuất hóa đơn, Hóa đơn, Giao hàng, Kho hàng, Yêu cầu mua hàng | Kết hợp CRM & Kế toán/Kho đồng bộ |
| 7 | Chăm sóc & Sau bán | Thẻ chăm sóc, Thẻ tư vấn, Hỗ trợ (Ticket), Phiếu bảo hành | Đã xác minh tài liệu |
| 8 | Kênh phân phối & Thị trường | Dự án bán hàng, Đối tác/Đối thủ/Nhà cung cấp, Nhà phân phối (NPP), Đi tuyến (Field Sales), Cổng thông tin (Portal) | Đã xác minh tài liệu |
| 9 | Quản trị & Tự động hóa | Mục tiêu (KPI), Báo cáo phân tích, Quy trình làm việc (Workflow), Quy trình phê duyệt, Thiết lập phân hệ & Trường tùy chỉnh, Mẫu in, Import/Export, Phân quyền, Nhật ký, Tích hợp API | Đã xác minh tài liệu |

---

## Chi Tiết Chức Năng Theo Phân Hệ

### 1. Bàn Làm Việc & Hoạt Động
- Dashboard tùy chỉnh widget, lọc theo thời gian/đơn vị/nhân viên, lưu bộ tham số biểu đồ.
- Quản lý Hoạt động: Nhiệm vụ, Cuộc gọi, Lịch hẹn, Ghi chú; gắn đa đối tượng liên quan; nhắc việc quá hạn/hôm nay.

### 2. Ao Cơ Hội & Tiềm Năng
- **Ao cơ hội:** Tiếp nhận thủ công/Webform/Excel/API; xem danh sách; lọc/tìm kiếm; kiểm tra trùng khi nhận xử lý; nhận xử lý chuyển sang Liên hệ/Khách hàng/Cơ hội; từ chối/hủy; đồng bộ ghi chú; truy vết ngược.
- **Tiềm năng:** CRUD; nhân bản; Import (XLS/XLSX/ODS/CSV); Export; gán nhãn; bàn giao chủ sở hữu hàng loạt; kiểm tra & gộp trùng (tối đa 3 bản ghi); chấm điểm tiềm năng; chuyển đổi tiềm năng kèm ghép trường (field mapping).

### 3. Khách Hàng & Liên Hệ
- **Khách hàng:** Phân loại Tổ chức / Cá nhân theo bố cục riêng; trích xuất thông tin định danh; nhiều địa chỉ (trụ sở, giao hàng, hóa đơn); nhiều liên hệ; Customer 360 dạng Tab; kiểm tra/gộp trùng nâng cao; thống kê doanh số, thực thu, công nợ, đơn hàng.
- **Liên hệ:** CRUD; đánh dấu người đại diện, người nhận hóa đơn, người nhận hàng; liên kết khách hàng; chuyển đổi từ Tiềm năng; lưu trạng thái nghỉ việc.

### 4. Cơ Hội & Quy Trình Bán Hàng
- Đa quy trình bán hàng; cấu hình giai đoạn, thứ tự, xác suất mặc định, loại dự báo (*Đang thực hiện*, *Thắng*, *Thua*).
- Màn hình danh sách và Kanban Pipeline; kéo thả chuyển giai đoạn; gắn hàng hóa vào cơ hội; sinh Báo giá / Đơn hàng từ Cơ hội; lịch sử chuyển giai đoạn.

### 5. Hàng Hóa, Chính Sách Giá & Khuyến Mại
- **Hàng hóa:** Hàng vật lý, dịch vụ, combo; nhiều đơn vị tính & quy đổi; giá bán trước/sau thuế; thuế suất; serial/lô; thiết lập không tính doanh số.
- **Chính sách giá:** Thiết lập theo nhóm khách hàng/khách hàng, thời gian hiệu lực, ĐVT, loại tiền, thứ tự ưu tiên; tự động áp giá khi lập Báo giá/Đơn hàng; tính lại giá theo tỷ lệ hoặc giá danh mục.
- **Khuyến mại:** Chiết khấu dòng, chiết khấu toàn đơn (sau thuế/trước thuế), tặng hàng khuyến mại, mua theo số lượng/giá trị; đánh dấu hàng khuyến mại.

### 6. Báo Giá & Đơn Hàng & Hợp Đồng
- **Báo giá:** Thêm/sửa/nhân bản; chọn hàng hóa hàng loạt/Excel; phiên bản báo giá; phê duyệt; gửi email/PDF; quy tắc bắt buộc duyệt mới được sinh Đơn hàng; **Sinh đơn hàng** (toàn bộ hoặc từng phần).
- **Đơn hàng:** Giao diện thêm nhanh & đầy đủ; đa trạng thái độc lập (Ghi doanh số, Phê duyệt, Giao hàng, Hóa đơn, Thanh toán, Trả hàng); khóa thông tin chung khi *Đề nghị ghi* / *Đã ghi*; thao tác hàng loạt *Đề nghị ghi DS*, *Ghi DS*, *Từ chối ghi DS*, *Đề nghị xuất hóa đơn*.
- **Hợp đồng:** Hợp đồng nguyên tắc / dài hạn / đơn lẻ; liên kết nhiều đơn hàng (hợp đồng cha-con); theo dõi hiệu lực, thanh lý, phụ lục.

### 7. Kho, Giao Hàng, Hóa Đơn, Thanh Toán, Công Nợ & Trả Lại Hàng Bán
- **Kho & Giao hàng:** Theo dõi tồn thực tế, giữ hàng, tồn khả dụng; phiếu xuất kho / phiếu giao hàng nhiều đợt; yêu cầu mua hàng khi thiếu tồn.
- **Hóa đơn:** Đề nghị xuất hóa đơn từ một hoặc gộp nhiều đơn hàng (chặn khi đơn ở *Bản nháp*); theo dõi hóa đơn phát hành/đồng bộ.
- **Thanh toán & Công nợ:** Ghi nhận thực thu từng phần/đa đơn; tính công nợ phải thu, tuổi nợ, hạn mức nợ, số ngày được nợ, đối chiếu công nợ.
- **Trả lại hàng bán:** Đề nghị trả từ đơn hàng đã *Đề nghị ghi* hoặc *Đã ghi*; tính doanh số hủy (trừ thuế theo thiết lập), chia doanh số hủy; duyệt/từ chối trả hàng; cập nhật giá trị trả lại và còn phải thu trên đơn hàng gốc; nhập kho hàng trả.

### 8. Chăm Sóc, Hỗ Trợ, Bảo Hành & Mở Rộng
- Thẻ chăm sóc, Thẻ tư vấn (hỗ trợ bố cục Phiếu sửa chữa), Support Ticket, Phiếu bảo hành (theo serial/ngày kích hoạt, tra cứu cổng thông tin), Chiến dịch Marketing, Dự án bán hàng, Đối tác/Đối thủ/Nhà cung cấp, Nhà phân phối (NPP + Portal đặt hàng), Đi tuyến Mobile (Check-in/Check-out).

### 9. Tự Động Hóa, Tùy Biến & Quản Trị Hệ Thống
- Mục tiêu & KPI; 20+ loại báo cáo phân tích (cơ hội, doanh số, công nợ, thực thu, hàng hóa, hoạt động); Quy trình làm việc (Workflow); Quy trình phê duyệt (mẫu & tùy chỉnh); Thiết lập phân hệ & trường tùy chỉnh + ghép trường; Mẫu in PDF/Word/Email; Import/Export hàng loạt; Global Search; Nhật ký hoạt động (Audit Log); Phân quyền vai trò; Tích hợp API/Webhook/Kế toán; Cài đặt tập trung & Backup/Restore.
