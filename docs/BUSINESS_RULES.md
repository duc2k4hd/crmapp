# Quy Tắc Nghiệp Vụ Tổng Thể (Business Rules)

Tài liệu này quy định các bất biến nghiệp vụ áp dụng xuyên suốt hệ thống CRM App.

---

## BR-01: Truy Xuất Nguồn Gốc & Bất Biến Lịch Sử
- Mọi chứng từ đều phải truy vết được nguồn gốc (Ao cơ hội -> Tiềm năng -> Khách hàng/Cơ hội -> Báo giá -> Đơn hàng -> Giao hàng/Hóa đơn/Thanh toán/Trả hàng).
- Không xóa vật lý khách hàng, liên hệ, sản phẩm hoặc chứng từ đã phát sinh giao dịch. Liên hệ nghỉ việc chỉ đổi trạng thái và giữ lịch sử.
- Thay đổi Master Data (đổi tên hàng, đổi giá bán, đổi địa chỉ khách hàng) **không được** làm thay đổi số liệu hoặc thông tin hiển thị trên Báo giá, Đơn hàng, Hóa đơn đã xác nhận trước đó.

## BR-02: Sinh Mã Nghiệp Vụ An Toàn
- Hỗ trợ cấu hình prefix và format trong Settings (ví dụ: `KH-000001`, `BG-2026-000001`, `DH-2026-000001`).
- Sinh mã bằng `number_sequences` với row-level lock trong transaction. Không bao giờ lấy `MAX(id) + 1`.
- Không tái sử dụng mã đã cấp ngay cả khi chứng từ bị hủy.

## BR-03: Ao Cơ Hội & Chuyển Đổi Tiềm Năng
- Webhook/API đẩy vào Ao cơ hội phải kiểm tra `idempotency_key` để không tạo trùng bản ghi khi gửi lại.
- Hai nhân sự không thể đồng thời nhận xử lý cùng một bản ghi Ao cơ hội (`lockForUpdate()` kiểm tra trạng thái hợp lệ).
- Chuyển đổi Tiềm năng phải chạy trong transaction nguyên tử, lưu `lead_conversions`, giữ nguyên bản ghi Lead gốc ở trạng thái `converted` (không xóa), chống chuyển đổi nhiều lần.

## BR-04: Kiểm Tra & Gộp Dữ Liệu Trùng
- Trùng chắc chắn dựa trên định danh tin cậy đã chuẩn hóa: Mã số thuế, Email chuẩn hóa, Điện thoại chuẩn hóa (có kiểm tra ngữ cảnh tổ chức vì nhiều nhân viên cùng công ty có thể dùng chung hotline), Mã KH, Mã hàng, External ID.
- Không coi trùng tên là trùng chắc chắn (chỉ cảnh báo nghi trùng).
- Gộp trùng yêu cầu chọn bản ghi chính, preview từng trường, ghi `customer_merges` (mapping ID cũ -> ID chính). Không tự động gộp dữ liệu tài chính chưa xác nhận.

## BR-05: Cơ Hội & Pipeline
- Chỉ tính giá trị cơ hội chính thức vào Pipeline từ một nguồn thống nhất (giá trị cơ hội hoặc báo giá chính thức được chọn làm nguồn giá trị cơ hội), không cộng gộp tất cả báo giá thuộc cùng cơ hội.
- Doanh số kỳ vọng = Giá trị cơ hội × Xác suất thắng (%). Không coi doanh số kỳ vọng là doanh số thực tế.
- Kéo thả Kanban phải đi qua endpoint/action backend kiểm tra điều kiện bắt buộc của giai đoạn và ghi `opportunity_stage_histories`.

## BR-06: Báo Giá & Chuyển Đổi Sang Đơn Hàng
- Sửa Báo giá đã gửi khách hoặc đã duyệt phải tạo phiên bản (`quotation_revisions`) mới, giữ nguyên phiên bản cũ để đối chiếu.
- Nếu cấu hình hệ thống bật quy tắc *"Bắt buộc Báo giá được phê duyệt mới được tạo Đơn hàng"*, hệ thống chặn chuyển đổi khi chưa `approved`.
- Chuyển đổi sang Đơn hàng ghi vào `quotation_order_allocations` theo từng dòng báo giá. Tổng số lượng đã chuyển của mỗi dòng không được vượt số lượng báo giá.
- Giá và điều khoản trên Đơn hàng kế thừa snapshot từ Báo giá tại thời điểm chuyển đổi, không tự nhảy theo bảng giá mới trừ khi người dùng chọn tính lại rõ ràng.

## BR-07: Tách Bạch Trạng Thái Đơn Hàng & Tài Chính
- Đã xác nhận đơn ≠ Đã giao hàng ≠ Đã xuất hóa đơn ≠ Đã thanh toán ≠ Đã ghi doanh số.
- Tạo đơn nháp ≠ Cơ hội thắng.
- Đặt cọc / Trả trước ≠ Doanh thu hoặc Doanh số cho đến khi đạt điều kiện ghi nhận.

## BR-08: Kho Hàng, Giao Hàng & Trả Hàng
- Dịch vụ không quản lý tồn kho.
- Tồn khả dụng = Tồn thực tế đạt chuẩn − Số lượng đang giữ hợp lệ. Hàng đang mua về không cộng vào tồn thực tế.
- Giữ hàng chỉ giảm tồn khả dụng, không giảm tồn thực tế. Chỉ trừ tồn thực tế khi **Xuất kho**. Không trừ tồn lần hai khi Xác nhận đơn hay Giao hàng thành công.
- Xuất kho ≠ Khách đã nhận hàng.
- Trả hàng dựa trên giá, chiết khấu, thuế lịch sử của dòng đơn gốc; số lượng trả <= số lượng còn quyền trả; không tự động tăng tồn kho bán được khi chưa nhận hàng & kiểm tra chất lượng; không tự động hoàn tiền ngay khi mới lập đề nghị trả hàng.

## BR-09: Tự Động Hóa & Phê Duyệt An Toàn
- Không cho nhập/thực thi mã PHP/JS/SQL tùy ý trong Workflow hoặc Custom Fields (`eval` bị cấm tuyệt đối).
- Workflow không được bỏ qua State Machine hay sửa trực tiếp bảng Ledger.
- Khi sửa trường ảnh hưởng tài chính của bản ghi đã gửi duyệt/đã duyệt, phải thu hồi/yêu cầu duyệt lại và lưu snapshot mới.
