# Context Phân Hệ: Báo Cáo Kinh Doanh (`REPORT_CONTEXT.md`)

1. **Mục tiêu:** Cung cấp 8 nhóm báo cáo phân tích chuyên sâu (Khách hàng, Tiềm năng, Cơ hội, Báo giá, Đơn hàng, Tài chính bán hàng, Hàng hóa, Hoạt động) với công thức minh bạch và drill-down chính xác 100% về chứng từ gốc.
2. **Phạm vi chức năng:** Tham số lọc đa chiều (kỳ báo cáo, người phụ trách, phòng ban, nhóm hàng, nhóm KH, trạng thái), biểu đồ Chart.js kết hợp bảng chi tiết, drill-down tới danh sách nguồn, xuất Excel/CSV/PDF, gửi báo cáo tuần/tháng tự động theo lịch.
3. **Nghiệp vụ:** Tuân thủ 100% [REPORT_FORMULAS.md](../REPORT_FORMULAS.md). Mọi số liệu báo cáo phải đối chiếu khớp tổng các bản ghi chi tiết khi drill-down. Không hardcode số liệu; không dùng cache cũ sai lệch dữ liệu tài chính.
4. **Trường dữ liệu:** `report_definitions` (`code`, `category`, `name`, `formula_version`, `default_filters_json`, `is_system`), `report_snapshots` (`report_definition_id`, `period_key`, `parameters_hash`, `payload_json`, `generated_at`).
5. **Database relationships:** Đọc tối ưu qua query/index trên toàn bộ bảng CRM Core, Sales, Ledger, Finance, Inventory.
6. **Routes:** `/reports`, `/reports/{category}/{slug}`, `/reports/{slug}/export`, `/reports/{slug}/drill-down` *(Kế hoạch Phase 13)*.
7. **Controllers:** `ReportController`.
8. **Services:** `CustomerReportService`, `SalesPipelineReportService`, `OrderFinanceReportService`, `ProductPerformanceReportService`, `ActivityEffectivenessReportService`.
9. **Actions:** `GenerateReportAction`, `ExportReportAction`.
10. **Jobs:** `SendWeeklyReportJob`, `SendMonthlyReportJob`, `BuildReportExportJob`.
11. **Events:** `ReportGenerated`.
12. **Listeners:** `AuditReportExportListener`.
13. **State Machine:** Không áp dụng.
14. **Frontend components:** Thư viện Báo cáo chia 8 danh mục (bố cục cây thư mục trái + bộ lọc & biểu đồ/bảng phải), Modal Drill-down danh sách chứng từ nguồn.
15. **Validation:** Giới hạn khoảng ngày hợp lệ, whitelist cột nhóm & sắp xếp; chống timeout với báo cáo lớn (đẩy qua Queue Export nếu vượt ngưỡng).
16. **Công thức:** Toàn bộ công thức định nghĩa tại [REPORT_FORMULAS.md](../REPORT_FORMULAS.md).
17. **Module phụ thuộc:** Tất cả các module nghiệp vụ & `IMPORT_EXPORT`, `NOTIFICATION`.
18. **Edge cases:** Quy đổi báo cáo đa tiền tệ về VND theo tỷ giá snapshot chứng từ; báo giá tách 3 đơn hàng chỉ tính 1 báo giá chuyển đổi thành công ở mẫu/tử tỷ lệ chuyển đổi báo giá.
19. **Test cases:** `TC-REP-05..12`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 13).
21. **Các vấn đề đã biết:** Cần chạy `EXPLAIN` và benchmark truy vấn báo cáo trên tập dữ liệu giả lập 100k–1M dòng ở Phase 18.
