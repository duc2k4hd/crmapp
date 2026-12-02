# Ma Trận Kiểm Thử (`TEST_MATRIX.md`)

| Mã nhóm | Phân hệ | Các test case bắt buộc | Loại test | Trạng thái |
|---|---|---|---|---|
| `TC-AUTH` | Auth & Security | Đăng nhập, khóa đăng ký công khai, 2FA TOTP/recovery, logout thiết bị khác, rate limit, security headers | Feature | Chưa triển khai |
| `TC-LP` | Ao cơ hội | Tiếp nhận webhook idempotent, claim lock 2 user đồng thời, chuyển đổi giữ ghi chú, chống nhận lặp | Feature / Integration | Chưa triển khai |
| `TC-LEAD` / `TC-CONV` | Tiềm năng & Chuyển đổi | Lead scoring, chuyển đổi tạo KH mới / dùng KH sẵn / tạo liên hệ / cơ hội, rollback khi step cuối lỗi, chống chuyển đổi đôi | Feature / Integration | Chưa triển khai |
| `TC-CUST` / `TC-DUP` | Khách hàng & Gộp trùng | Cá nhân/DN, đa địa chỉ, Customer 360, phát hiện trùng MST/SĐT/Email chuẩn hóa, gộp giữ lịch sử & công nợ, không xóa vật lý | Feature / Integration | Chưa triển khai |
| `TC-OPP` | Cơ hội & Pipeline | Chuyển giai đoạn validate điều kiện, tính weighted forecast, thắng/thua/mở lại, `stage_histories`, không đếm trùng pipeline | Feature | Chưa triển khai |
| `TC-PRICE` | Pricing Engine | SL nguyên/thập phân, đơn giá thập phân, CK %, CK tiền, CK toàn đơn phân bổ phần lẻ, VAT hỗn hợp, giá gồm/chưa gồm VAT, không chịu thuế, hàng tặng, phí ship, giá sàn, thứ tự ưu tiên chính sách giá | Unit | Chưa triển khai |
| `TC-QUOTE` | Báo giá | Nháp, duyệt, gửi, hết hạn, revision comparison, chuyển đơn toàn phần/từng phần, khóa double-click race condition, snapshot giá, PDF nhiều trang tiếng Việt | Feature / Integration | Chưa triển khai |
| `TC-ORD` | Đơn hàng | Tạo trực tiếp/từ báo giá, 7 trục State Machine, đã thanh toán chưa giao, đã giao chưa thanh toán, chặn trạng thái mâu thuẫn | Feature / Integration | Chưa triển khai |
| `TC-SR` | Ghi doanh số | Đề nghị, duyệt ghi, từ chối, hủy, chia doanh số tổng = 100%, SP không tính DS, trước/sau thuế, trả hàng giảm DS, báo cáo theo `recognition_date` | Unit / Integration | Chưa triển khai |
| `TC-INV` / `TC-DEL` | Kho & Giao hàng | Nhập/xuất/giữ/giải phóng kho, 2 đơn giữ đồng thời không âm tồn khả dụng, giao từng phần, hoàn hàng lỗi vào kho cách ly, serial/lô, quy đổi ĐVT, rebuild stock balance | Integration | Chưa triển khai |
| `TC-REC` / `TC-PAY` | Công nợ & Thanh toán | Phải thu không đếm trùng, thanh toán trước, 1 phần, 1 phiếu thu phân bổ nhiều đơn, trả dư (`unallocated`), tuổi nợ, quá hạn | Unit / Integration | Chưa triển khai |
| `TC-RET` | Trả lại hàng bán | Trả 1 phần nhiều lần, giá/CK/VAT gốc, không tăng tồn trước khi kiểm hàng, không hoàn tiền trước khi duyệt, điều chỉnh công nợ/DS | Feature / Integration | Chưa triển khai |
| `TC-AUTO` / `TC-INT` | Workflow & Tích hợp | Điều kiện AND/OR, chống vòng lặp, outbox sau commit, webhook HMAC/replay, idempotency, reconciliation | Feature / Integration | Chưa triển khai |
| `TC-UI` | Giao diện & Responsive | Desktop 1440px, Tablet 768px, Mobile 320–414px, Global Search `Ctrl+K`, Data Table, Bottom Sheet, Full-screen Báo giá, Paste Excel, 0 JS errors, 0 overflow | Browser | Chưa triển khai |
| `TC-E2E` | Nghiệm thu 8 bước | Toàn trình Ao cơ hội -> Tiềm năng -> KH -> Báo giá -> Đơn -> Giao 2 lần -> Thanh toán 1 phần -> Trả 2 SP -> Thanh toán hết -> Khớp báo cáo 0đ sai lệch | E2E Integration | Chưa triển khai |
