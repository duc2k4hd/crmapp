# Context Phân Hệ: Tổng Quan Kinh Doanh (`DASHBOARD_CONTEXT.md`)

1. **Mục tiêu:** Cung cấp màn hình Bàn làm việc Enterprise hiển thị chính xác KPI kinh doanh và danh sách công việc cần xử lý có drill-down trực tiếp.
2. **Phạm vi chức năng:** Khối Tổng quan kinh doanh (24 chỉ số), Khối Công việc cần xử lý (12 mục nhắc việc), Bộ lọc kỳ/người phụ trách, Tùy chỉnh & lưu bố cục widget.
3. **Nghiệp vụ:** Tuyệt đối không hardcode số liệu; mọi widget tổng hợp trực tiếp từ nguồn chuẩn (`sales_recognition_entries`, `orders`, `payments`, `receivables`, `opportunities`, `activities`, `support_tickets`, `warranties`) và link thẳng tới danh sách bản ghi nguồn đã lọc sẵn.
4. **Trường dữ liệu:** `user_settings.dashboard_layout` (JSON cấu hình vị trí/ẩn hiện widget), tham số lọc (`period`, `from_date`, `to_date`, `owner_id`).
5. **Database relationships:** Đọc tổng hợp từ các bảng nghiệp vụ; lưu cấu hình vào `user_settings`.
6. **Routes:** `/dashboard`, `/dashboard/layout` *(Kế hoạch Phase 1 & 13)*.
7. **Controllers:** `DashboardController` *(Kế hoạch Phase 1)*.
8. **Services:** `DashboardMetricsService`, `ActionQueueService` *(Kế hoạch Phase 1/13)*.
9. **Actions:** `SaveDashboardLayoutAction` *(Kế hoạch Phase 13)*.
10. **Jobs:** `WarmDashboardSnapshotJob` (nếu dữ liệu >100k dòng, có kiểm soát và đối soát).
11. **Events:** Không phát sinh trực tiếp; lắng nghe cập nhật nếu dùng projection.
12. **Listeners:** Cập nhật cache/projection vô hiệu hóa an toàn khi có biến động chứng từ.
13. **State Machine:** Không áp dụng.
14. **Frontend components:** Grid KPI cards gọn (tabular numbers), Chart.js (Doanh số theo kỳ, Funnel Pipeline, Tuổi nợ), Danh sách việc cần làm có badge số lượng & link drill-down.
15. **Validation:** Validate khoảng ngày hợp lệ, whitelist widget key khi lưu bố cục.
16. **Công thức:** Tuân thủ 100% [REPORT_FORMULAS.md](../REPORT_FORMULAS.md).
17. **Module phụ thuộc:** `LEAD`, `CUSTOMER`, `OPPORTUNITY`, `QUOTATION`, `ORDER`, `SALES_RECOGNITION`, `PAYMENT`, `RECEIVABLE`, `ACTIVITY`, `SUPPORT`, `WARRANTY`, `TARGET`.
18. **Edge cases:** Kỳ có 0 dữ liệu hiển thị `0 ₫` hoặc empty state rõ; mẫu số bằng 0 khi tính tỷ lệ hoàn thành KPI/tỷ lệ thắng trả `0%`.
19. **Test cases:** `TC-DASH-01..05`.
20. **Trạng thái phát triển:** `Đang triển khai (Khung Phase 1)` — Đã triển khai `DashboardController` và `dashboard/index.blade.php` hiển thị số liệu nền tảng thật và nhật ký gần đây; 24 chỉ số kinh doanh & 12 action queue đầy đủ cùng tùy chỉnh bố cục sẽ hoàn thiện tại Phase 3–13 khi các bảng nghiệp vụ tồn tại.
21. **Các vấn đề đã biết:** Cần tối ưu query bằng composite index và aggregate query khi triển khai các module bán hàng.
