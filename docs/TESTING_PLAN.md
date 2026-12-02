# Kế Hoạch Kiểm Thử (`TESTING_PLAN.md`)

## 1. Công Cụ & Phân Tầng Kiểm Thử
- **Unit & Feature & Integration Tests:** PHPUnit `12.5` chạy trên MySQL 9 (cùng engine InnoDB với production cho các test transaction/locking) hoặc SQLite chỉ cho unit test thuần tính toán không phụ thuộc lock.
- **Browser / E2E UI Tests:** Playwright hoặc Laravel Dusk kiểm tra desktop (`1440px`) và mobile (`375px`), phát hiện JS error và overflow ngang.
- **Thư mục:** `/tests/Unit/`, `/tests/Feature/`, `/tests/Integration/`, `/tests/Browser/`.

---

## 2. Quy Tắc Bắt Buộc Khi Viết & Chạy Test
1. **Không gửi email thật**, không gọi webhook thật ra ngoài trong test (dùng Mail::fake / Http::fake cho lớp transport, nhưng **không** mock logic nghiệp vụ lõi).
2. **Không sửa expectation để hợp thức hóa lỗi**, không bỏ qua test failed.
3. **Chỉ báo cáo test pass** sau khi chạy lại sau lần sửa code cuối cùng và thấy toàn bộ case pass.
4. **Mục tiêu coverage:** >= 90% cho `PricingEngine`, `SalesRecognition`, `Receivable` & `PaymentAllocation`, `InventoryLedger`, `StateMachines`.
5. **Kịch bản nghiệm thu E2E 8 bước bắt buộc (Mục 74):**
   - Bước 1: Ao cơ hội -> Tiềm năng -> Khách hàng + Liên hệ + Cơ hội (chống trùng khi retry).
   - Bước 2: Báo giá 10 × 1.000.000đ, CK 10%, VAT 10% -> Hàng 10.000.000đ, CK 1.000.000đ, Trước thuế 9.000.000đ, Thuế 900.000đ, Tổng 9.900.000đ.
   - Bước 3: Chốt Báo giá -> Đơn hàng 9.900.000đ (snapshot giá), ghi doanh số trước thuế 9.000.000đ.
   - Bước 4: Tồn 20 -> Giao lần 1 (6) + lần 2 (4) -> Đã giao 10, còn 0, tồn kho = 10 (không trừ 2 lần).
   - Bước 5: Hóa đơn / Phải thu 9.900.000đ, thanh toán 4.000.000đ -> Còn phải thu 5.900.000đ (`partially_paid`).
   - Bước 6: Trả lại 2 chiếc -> Trước thuế trả 1.800.000đ, thuế 180.000đ, tổng trả 1.980.000đ -> Tồn = 12, doanh số ròng = 7.200.000đ, giá trị sau ĐC = 7.920.000đ, còn phải thu = 3.920.000đ.
   - Bước 7: Thanh toán nốt 3.920.000đ -> Thực thu 7.920.000đ, còn phải thu = 0đ.
   - Bước 8: Đối chiếu Dashboard, Báo cáo doanh số, Thực thu, Công nợ, Tồn kho, Customer 360, KPI, sai số = 0đ.
   - Cộng thêm các kịch bản biên: thanh toán trước giao hàng, nhiều đơn từ 1 báo giá, nhiều hóa đơn từ 1 đơn, 1 phiếu thu phân bổ nhiều đơn, trả hàng sau khi đã thanh toán đủ.
