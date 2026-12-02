# Quy Trình Bán Hàng Chuẩn (Sales Process)

Tài liệu mô tả luồng dữ liệu liên kết xuyên suốt 30 bước nghiệp vụ trên CRM App.

```
[1. Tiếp nhận] Ao cơ hội (Webform/API/Hotline/Nhập tay)
       │ (Nhận xử lý + Kiểm tra trùng)
       ▼
[2. Nuôi dưỡng] Tiềm năng (Chấm điểm, Chăm sóc, Hoạt động)
       │ (Chuyển đổi nguyên tử trong DB Transaction)
       ▼
[3. Quản lý 360] Khách hàng (Tổ chức/Cá nhân, Địa chỉ) + Liên hệ
       │
       ▼
[4. Thúc đẩy] Cơ hội bán hàng (Sales Pipeline / Kanban)
       │ (Sinh báo giá kế thừa thông tin)
       ▼
[5. Báo giá] Pricing Engine + Chính sách giá + Khuyến mại -> Phê duyệt -> Gửi PDF
       │ (Khách chấp nhận -> Sinh đơn toàn phần/từng phần)
       ▼
[6. Chốt đơn] Đơn hàng (7 trục trạng thái) + Hợp đồng
       │
       ├──► [7a. Ghi doanh số] Đề nghị -> Phê duyệt -> Ghi sổ Sales Recognition Ledger -> KPI
       │
       ├──► [7b. Thực hiện đơn] Giữ kho -> Xuất kho -> Giao hàng nhiều lần (hoặc Yêu cầu mua hàng)
       │
       └──► [7c. Tài chính] Đề nghị xuất hóa đơn -> Hóa đơn -> Khoản phải thu -> Thanh toán (Allocation)
                   │
                   ▼ (Nếu phát sinh sự cố)
             [8. Trả lại hàng bán] Đề nghị -> Duyệt -> Nhận & Kiểm hàng -> Nhập kho -> Giảm doanh số & Công nợ
                   │
                   ▼
             [9. Sau bán & Giữ chân] Phiếu bảo hành -> Thẻ chăm sóc / Tư vấn -> Ticket -> Mua lại (RFM)
```

---

## Quy Tắc Liên Kết Dữ Liệu Giữa Các Bước
1. Mọi bản ghi sinh ra ở bước sau đều lưu `source_type`/`source_id` hoặc khóa ngoại rõ ràng về bước trước (`lead_pool_id`, `lead_id`, `opportunity_id`, `quotation_id`, `order_id`, `delivery_id`).
2. Trên màn hình **Customer 360**, hệ thống truy vấn trực tiếp từ các bảng chuẩn theo `customer_id` để hiển thị toàn bộ vòng đời (Tiềm năng nguồn, Liên hệ, Cơ hội, Báo giá, Đơn hàng, Hợp đồng, Hóa đơn, Giao hàng, Thanh toán, Công nợ, Bảo hành, Trả hàng, Lịch sử hoạt động).
3. Nếu một Khách hàng phát sinh trực tiếp từ Đơn hàng mà không qua Tiềm năng/Cơ hội, các nhánh trước đó cho phép `NULL` hợp lệ mà vẫn bảo toàn tính nhất quán từ bước hiện tại trở về sau.
