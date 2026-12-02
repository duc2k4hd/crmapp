# Nghiên Cứu Hệ Thống MISA AMIS CRM

- **Ngày thực hiện kiểm tra tài liệu:** 02/12/2026
- **Phạm vi:** Nghiên cứu tài liệu công khai chính thức của MISA AMIS CRM (`helpcrm.misa.vn`, `amis.misa.vn`) để làm tiêu chuẩn tham chiếu chức năng, quy trình nghiệp vụ, cấu trúc liên kết dữ liệu và trải nghiệm quản lý cho dự án **CRM App**.
- **Nguyên tắc trung thực:** Chỉ ghi nhận các hành vi đã đọc được từ tài liệu chính thức. Các chi tiết nội bộ không công khai (như cấu trúc bảng CSDL gốc của MISA hoặc thuật toán nội bộ không mô tả) được đánh dấu **Chưa xác minh đầy đủ**; các điểm điều chỉnh cho phù hợp kiến trúc độc lập của CRM App được đánh dấu **Khác biệt có chủ đích**. Không sao chép mã nguồn, nhận diện thương hiệu hay tài nguyên độc quyền của MISA.

---

## 1. Nguồn Tài Liệu Tham Chiếu Chính Thức

| STT | Chủ đề | URL tham chiếu | Trạng thái kiểm tra |
|---|---|---|---|
| 1 | Trang chủ tài liệu trợ giúp CRM | https://helpcrm.misa.vn/ | Đã xác minh từ tài liệu |
| 2 | Trang giới thiệu sản phẩm & bảng giá | https://amis.misa.vn/phan-mem-crm-amis/ ; https://amis.misa.vn/bang-gia-phan-mem-misa-amis-crm/ | Đã xác minh từ tài liệu |
| 3 | Giới thiệu AMIS CRM & Quyền chức năng | https://helpcrm.misa.vn/kb/gioi-thieu-amis-crm/ ; https://helpcrm.misa.vn/kb/quyen-chuc-nang-tren-amis-crm/ | Đã xác minh từ tài liệu |
| 4 | Thiết lập phân hệ & Trường | https://helpcrm.misa.vn/kb/thiet-lap-phan-he/ | Đã xác minh từ tài liệu |
| 5 | Ao cơ hội, Tiềm năng, Khách hàng, Liên hệ | https://helpcrm.misa.vn/kb/tiem-nang/ ; https://helpcrm.misa.vn/kb/khach-hang/ ; https://helpcrm.misa.vn/kb/lien-he/ | Đã xác minh từ tài liệu |
| 6 | Cơ hội, Báo giá, Đơn hàng | https://helpcrm.misa.vn/kb/co-hoi/ ; https://helpcrm.misa.vn/kb/bao-gia/ ; https://helpcrm.misa.vn/kb/don-hang/ | Đã xác minh từ tài liệu |
| 7 | Hoạt động, Chính sách giá, Mục tiêu | https://helpcrm.misa.vn/kb/hoat-dong/ ; https://helpcrm.misa.vn/kb/chinh-sach-gia/ ; https://helpcrm.misa.vn/kb/muc-tieu/ | Đã xác minh từ tài liệu |
| 8 | Ghi nhận & Từ chối ghi doanh số đơn hàng | https://helpcrm.misa.vn/kb/de-nghi-ghi-doanh-so-don-hang/ ; https://helpcrm.misa.vn/kb/ghi-tu-choi-ghi-doanh-so-don-hang/ | Đã xác minh từ tài liệu |
| 9 | Trả lại hàng bán | https://helpcrm.misa.vn/kb/tra-lai-hang-ban/ | Đã xác minh từ tài liệu |
| 10 | Quy trình bán hàng, Làm việc, Phê duyệt | https://helpcrm.misa.vn/kb/thiet-lap-quy-trinh-ban-hang/ ; https://helpcrm.misa.vn/kb/quy-trinh-lam-viec/ ; https://helpcrm.misa.vn/kb/them-moi-quy-trinh-phe-duyet/ | Đã xác minh từ tài liệu |
| 11 | Tính năng mới bản web | https://helpcrm.misa.vn/kb/tinh-nang-moi-ban-web/ | Đã xác minh từ tài liệu |
| 12 | Môi trường demo thực tế | Chưa có quyền truy cập môi trường demo do người dùng cung cấp | Chưa xác minh đầy đủ |

---

## 2. Phân Tích Chiều Sâu Nghiệp Vụ Đã Xác Minh Từ MISA AMIS CRM

### 2.1. Chuỗi chuyển đổi dữ liệu đầu phễu (Ao cơ hội -> Tiềm năng -> Khách hàng/Liên hệ/Cơ hội)
- **Ao cơ hội:** Tiếp nhận đầu mối từ nhiều kênh (Webforms, mạng xã hội, tổng đài, nhập tay...). Tình trạng ghi nhận trong tài liệu gồm: *Chưa xử lý*, *Đang xử lý*, *Đã chuyển cho NVKD*, *KD đang xử lý*, *Đã sinh cơ hội*. Khi **Nhận xử lý**, người dùng chọn chuyển thành Khách hàng, Liên hệ hoặc Cơ hội; nội dung trao đổi trong Ao cơ hội được đồng bộ thành Ghi chú của bản ghi đích; Ao cơ hội sau xử lý chuyển trạng thái *Đã sinh cơ hội* và lưu liên kết truy vết ngược.
- **Kiểm tra trùng và Gộp trùng:**
  - Trong **Ao cơ hội**: Không hỗ trợ gộp trùng trực tiếp bên trong danh sách Ao cơ hội; việc kiểm tra trùng và chọn gộp ("Thêm vào bản ghi đã tồn tại") diễn ra tại thời điểm **Nhận xử lý** hoặc **Chuyển đổi tiềm năng**.
  - Trong **Khách hàng / Tiềm năng / Hàng hóa**: Hỗ trợ chọn tối đa 3 bản ghi để gộp, chọn bản ghi chính, dùng chế độ gộp nâng cao để nhặt từng trường từ các bản ghi phụ, tự động dồn tệp đính kèm, ghi chú, hoạt động về bản ghi chính; thao tác gộp không thể khôi phục.
  - **Ghép trường (Field Mapping):** Trong *Thiết lập > Tùy chỉnh > Phân hệ và trường*, hỗ trợ cấu hình ghép trường khi nhận xử lý Ao cơ hội hoặc chuyển đổi Tiềm năng để tránh lỗi thiếu trường bắt buộc ở phân hệ đích.

### 2.2. Quản lý Khách hàng, Liên hệ và Bố cục
- Phân tách **Khách hàng tổ chức** và **Khách hàng cá nhân** bằng mẫu bố cục riêng; hỗ trợ trích xuất thông tin từ CCCD/hộ chiếu, nhân bản, nhập khẩu từ Excel/CSV (`.xls`, `.xlsx`, `.ods`, `.csv`), quy định bắt buộc dùng **Mã** thay vì Tên cho các trường tham chiếu khi import và cấm các ký tự `"`, `|`, `<>`.
- **Liên hệ:** Gắn với Khách hàng tổ chức (vai trò đại diện, mua hàng, kế toán...), có thể thêm trực tiếp từ tab *Liên hệ* trong chi tiết Khách hàng hoặc chuyển đổi từ Tiềm năng.
- **Màn hình chi tiết dạng Tab:** Chia các tab thông tin chi tiết, lịch sử giao dịch, lịch sử chăm sóc, liên hệ, báo giá, cơ hội, đơn hàng, email đã gửi.

### 2.3. Cơ hội & Quy trình bán hàng (Sales Pipeline)
- Quản lý các giai đoạn bán hàng theo quy trình chuẩn (Tiếp cận -> Khảo sát nhu cầu -> Báo giá/Đàm phán -> Kết thúc thắng / Kết thúc thua).
- Mỗi giai đoạn gắn với loại dự báo (*Đang thực hiện*, *Kết thúc thành công/Thắng*, *Kết thúc thất bại*).
- Theo dõi lịch sử chuyển giai đoạn qua báo cáo *Phân tích cơ hội theo giai đoạn* và *Tình hình chuyển giai đoạn cơ hội*; hỗ trợ cập nhật giai đoạn tự động qua Workflow khi hoàn thành hoạt động.

### 2.4. Chính sách giá, Khuyến mại, Báo giá và Thuế/Chiết khấu
- **Chính sách giá:** Thiết lập theo đối tượng (tất cả hoặc nhóm khách hàng), khoảng thời gian hiệu lực (*Từ ngày – Đến ngày*), loại tiền, đơn vị tính. Cơ chế áp dụng tự động khi lập Báo giá/Đơn hàng dựa trên Khách hàng, Thời gian, Nhân viên/Cơ cấu tổ chức, Đơn vị tính. Quy tắc ưu tiên xác minh từ tài liệu: ưu tiên chính sách có **thứ tự ưu tiên thấp hơn** (số nhỏ hơn); nếu cùng cấp ưu tiên thì chọn chính sách có **đơn giá thấp hơn**.
- **Chiết khấu và Thuế (VAT):**
  - Mặc định khi chiết khấu theo từng mã hàng: lấy đơn giá trước thuế trừ tiền chiết khấu rồi mới tính thuế GTGT.
  - Khi cần chiết khấu sau thuế: dùng chiết khấu toàn bộ đơn hàng hoặc bật tùy chọn *Tiền chiết khấu sau thuế* / *Giá bán là đơn giá sau thuế* để quy đổi ngược tỷ lệ và tiền chiết khấu.
- **Báo giá -> Đơn hàng:**
  - Có nút **Sinh đơn hàng** trực tiếp từ Báo giá để kế thừa toàn bộ khách hàng, hàng hóa, số lượng, đơn giá.
  - Có thiết lập cảnh báo/chặn trong *Thiết lập chung > Hàng hóa và đơn hàng > Cảnh báo đơn hàng*: *"Bắt buộc Báo giá phải được phê duyệt mới được tạo Đơn hàng"* (tùy chọn *Không cho phép* hoặc *Cảnh báo*).

### 2.5. Đơn hàng, Ghi doanh số và Đề nghị xuất hóa đơn
- **Tình trạng ghi doanh số (Sales Status):** Xác minh từ tài liệu gồm *Bản nháp*, *Đề nghị ghi*, *Đã ghi*, *Từ chối ghi*, *Hủy doanh số*.
  - Nút **Đề nghị ghi DS** áp dụng khi đơn đang ở *Bản nháp* hoặc *Từ chối ghi*; hệ thống tự tính doanh số (có thể trừ chi phí đơn hàng tùy thiết lập).
  - Nút **Ghi doanh số** áp dụng khi đơn đang ở *Đề nghị ghi* -> chuyển thành *Đã ghi*.
  - Nút **Từ chối ghi doanh số** áp dụng khi đơn ở *Đề nghị ghi* hoặc *Đã ghi* -> chuyển thành *Từ chối ghi doanh số*.
  - Khi ở trạng thái *Đề nghị ghi* hoặc *Đã ghi*, mặc định khóa thông tin chung đơn hàng (có cấu hình cho phép sửa bảng hàng hóa nếu doanh nghiệp bật).
- **Đề nghị xuất hóa đơn:** Không cho phép đề nghị xuất hóa đơn khi đơn hàng có tình trạng ghi doanh số là *Bản nháp*. Cho phép chọn nhiều đơn hàng để gộp chung thành một hóa đơn cho khách hàng.

### 2.6. Trả lại hàng bán
- Chỉ áp dụng chọn đơn hàng có tình trạng ghi doanh số là *Đề nghị ghi* hoặc *Đã ghi* (hoặc tạo trực tiếp từ chi tiết đơn hàng).
- Quy trình xác minh: Tạo đề nghị (Nháp) -> **Đề nghị trả hàng** (tự động tính doanh số hủy, có tùy chọn trừ thuế theo cấu hình hàng hóa, hỗ trợ phân chia doanh số hủy cho nhiều nhân viên) -> Cấp quản lý **Đồng ý trả hàng** hoặc **Từ chối trả hàng** (hỗ trợ duyệt hàng loạt) -> Cập nhật *Giá trị trả lại* và *Còn phải thu* trên đơn hàng gốc, đồng bộ sang phân hệ kế toán.

### 2.7. Báo cáo Công nợ & Doanh số
- Xác minh công thức trong báo cáo *Tổng hợp công nợ theo Đơn vị/NVKD* và *Tổng hợp công nợ theo khách hàng*:
  - `Còn phải thu đầu kỳ = Giá trị đơn hàng/thanh lý kỳ trước - Thực thu kỳ trước - Giá trị trả lại kỳ trước`.
  - *Thực thu kỳ trước* tổng hợp từ tab *Thực thu* trên chi tiết đơn hàng có ngày thanh toán/ghi sổ nhỏ hơn ngày bắt đầu kỳ báo cáo.

### 2.8. Chăm sóc sau bán, Mở rộng & Tích hợp hệ sinh thái
- **Thẻ chăm sóc** và **Thẻ tư vấn** (có thể cấu hình bố cục *Phiếu sửa chữa* gắn thông tin bảo hành, hàng hóa, địa chỉ).
- **Phiếu bảo hành:** Lập từ thực xuất đơn hàng hoặc đơn hàng NPP; hỗ trợ **Cổng thông tin (Portal)** để đại lý/NPP đặt hàng và tra cứu bảo hành theo serial/ngày kích hoạt.
- **Đi tuyến (CRM Mobile):** Lộ trình ghé thăm, trạng thái đã/chưa ghé thăm, Check-in/Check-out định vị, ghi nhận trao đổi và lên đơn/áp dụng khuyến mại trên mobile.
- **Quy trình tự động:** *Quy trình làm việc (Workflow)* và *Quy trình phê duyệt* (tối đa 20 quy trình phê duyệt mỗi phân hệ trên MISA).
- **Đồng bộ kế toán (AMIS Kế toán):** Cấu hình đồng bộ 1 chiều/2 chiều cho Khách hàng (theo mã/ID), Hàng hóa (bao gồm Combo, đánh dấu hàng khuyến mại), Đơn hàng/Hợp đồng cha-con, số lượng thực giao, công nợ (hạn mức nợ, số ngày được nợ), thực thu và trả lại hàng bán.

---

## 3. Các Điểm Chưa Xác Minh Đầy Đủ (Do Giới Hạn Tài Liệu Công Khai)

1. Cơ chế khóa dòng (row locking) và idempotency nội bộ phía server của MISA.
2. Toàn bộ schema CSDL nội bộ và tên cột vật lý của MISA AMIS CRM.
3. Quy tắc làm tròn từng dòng khi phân bổ chiết khấu toàn đơn có nhiều mức VAT hỗn hợp.
4. Giới hạn chính xác số lượng bản ghi tối đa trên từng thao tác hàng loạt ngoài thao tác gộp trùng (tối đa 3 bản ghi).
5. Giao diện và hành vi chi tiết chỉ xuất hiện khi đăng nhập môi trường demo thực tế (hiện chưa được cung cấp).

Tất cả các điểm trên được thiết kế bài bản theo chuẩn tài chính/ERP trong hệ thống tài liệu kiến trúc của CRM App và ghi rõ trạng thái **Chưa xác minh đầy đủ** hoặc **Khác biệt có chủ đích** trong `FEATURE_PARITY_MATRIX.md` và `BUSINESS_RULE_COMPARISON.md`.
