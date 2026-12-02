# Đặc Tả Yêu Cầu Hệ Thống (Requirements)

## 1. Yêu Cầu Chức Năng Theo 30 Bước Vòng Đời Khách Hàng
1. Tiếp nhận đầu mối đa kênh vào **Ao cơ hội** (chống trùng webhook).
2. Phân loại, sàng lọc, chấm điểm **Tiềm năng** (Lead Scoring giải thích được).
3. Kiểm tra trùng theo MST, SĐT/Email chuẩn hóa, tên + địa chỉ; gộp trùng có preview và lịch sử.
4. Chuyển đổi Tiềm năng thành Khách hàng / Liên hệ / Cơ hội trong DB transaction nguyên tử.
5. Quản lý **Khách hàng 360** (cá nhân & doanh nghiệp, đa địa chỉ, đa liên hệ, thống kê, RFM).
6. Quản lý **Hoạt động & Chăm sóc** (Nhiệm vụ, Cuộc gọi, Lịch hẹn, Email, Ghi chú, Timeline thống nhất).
7. Quản lý **Cơ hội & Sales Pipeline** (đa quy trình, Kanban kéo thả có validate, lịch sử giai đoạn, dự báo doanh số).
8. Quản lý **Hàng hóa, ĐVT quy đổi, Chính sách giá & Khuyến mại**.
9. Quản lý **Báo giá** (nhập liệu tốc độ cao, paste Excel, Pricing Engine, versioning/revision, phê duyệt, PDF tiếng Việt, gửi email).
10. Chuyển **Báo giá -> Đơn hàng** toàn phần hoặc từng phần có kiểm soát số lượng và khóa chống tạo trùng.
11. Quản lý **Đơn hàng & Hợp đồng** với 7 trục trạng thái độc lập.
12. Quản lý **Kho nội bộ & Giao hàng nhiều lần** (giữ hàng, xuất kho, giao hàng, yêu cầu mua hàng khi thiếu tồn).
13. Quản lý **Hóa đơn & Đề nghị xuất hóa đơn** (hỗ trợ gộp nhiều đơn, tách biệt chứng từ nội bộ và hóa đơn điện tử).
14. Quản lý **Ghi nhận doanh số** qua Sales Recognition Ledger bất biến (chia doanh số, từ chối, hủy, điều chỉnh).
15. Quản lý **Thanh toán (Thực thu) & Công nợ** (phân bổ 1 phiếu thu cho nhiều đơn, trả trước chưa phân bổ, tuổi nợ, đối chiếu công nợ).
16. Quản lý **Trả lại hàng bán** (duyệt, nhận hàng kiểm tra, nhập kho, giảm trừ doanh số, điều chỉnh công nợ/hoàn tiền).
17. Quản lý **Sau bán hàng**: Thẻ chăm sóc, Thẻ tư vấn, Support Ticket (SLA), Phiếu bảo hành (serial/kích hoạt).
18. Quản lý **Marketing & Mở rộng**: Chiến dịch, Dự án bán hàng, Đối tác/Đối thủ/NCC, Nhà phân phối, Đi tuyến, Cổng khách hàng.
19. Quản lý **Mục tiêu KPI, Báo cáo quản trị & Dashboard** (drill-down khớp 100% dữ liệu nguồn).
20. **Tự động hóa & Quản trị**: Workflow Engine, Approval Engine, Trường tùy chỉnh, Mẫu in, Import/Export lớn, Global Search, Audit Log, Settings, PWA Mobile, Backup/Restore.

---

## 2. Yêu Cầu Phi Chức Năng (Non-Functional Requirements)
- **Độ chính xác tài chính:** Sai số = 0đ; mọi phép tính tiền dùng decimal arithmetic và được server tính lại; lưu `calculation_version`.
- **Hiệu năng mục tiêu:** Hoạt động mượt với 100.000 khách hàng/liên hệ/tiềm năng/hàng hóa/báo giá/đơn hàng và 1.000.000 dòng chứng từ/hoạt động; server-side pagination; không N+1; Import/Export chạy Queue theo chunk.
- **Bảo mật:** Private auth mặc định, 2FA, CSRF/XSS/SQLi/SSRF protection, file nhạy cảm lưu private storage qua controller có authorization.
- **Khả năng mở rộng:** Schema sẵn sàng đa nhân sự (`owner_id`, `assigned_to`, `department_id`, `approved_by`) và đa kênh tích hợp (`/api/v1/`).
- **Trải nghiệm thiết bị:** Desktop mật độ thông tin cao; Mobile chuẩn native-like (Bottom Navigation, Bottom Sheet, Full-screen selector/dialog, không overflow ngang từ 320px đến 1920px, PWA installable).
