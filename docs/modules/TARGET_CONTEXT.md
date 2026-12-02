# Context Phân Hệ: Mục Tiêu & KPI (`TARGET_CONTEXT.md`)

1. **Mục tiêu:** Thiết lập, phân bổ và đo lường chính xác các chỉ tiêu kinh doanh (Doanh số, Doanh thu, Thực thu, Số đơn, Khách hàng mới/quay lại, Tiềm năng, Cơ hội, Hoạt động) theo kỳ và đối tượng.
2. **Phạm vi chức năng:** Giao chỉ tiêu theo ngày/tuần/tháng/quý/năm/khoảng tùy chỉnh; theo người phụ trách/phòng ban/sản phẩm/nhóm SP/khách hàng; phân bổ chỉ tiêu (`target_allocations`); tính kết quả thực hiện tự động từ đúng nguồn sự kiện (`target_measurements`); điều chỉnh KPI khi trả hàng/hủy doanh số.
3. **Nghiệp vụ:** Chỉ tiêu Thực thu chỉ lấy từ `payments` đã xác nhận (không lấy giá trị đơn hàng). Chỉ tiêu Doanh số lấy từ `sales_recognition_entries - reversals` theo `recognition_date`. Không chia cho 0 khi tính tỷ lệ hoàn thành. Không sửa âm thầm kết quả KPI lịch sử.
4. **Trường dữ liệu:** `sales_targets` (`code`, `name`, `metric_type`, `period_type`, `start_date`, `end_date`, `target_value`, `scope_type`, `scope_id`, `product_category_id`, `owner_id`, `status`), `target_allocations` (`target_id`, `assignee_type`, `assignee_id`, `allocated_value`), `target_measurements` (`target_id`, `measured_at`, `actual_value`, `attainment_rate`, `breakdown_json`).
5. **Database relationships:** `SalesTarget` hasMany `TargetAllocation`, `TargetMeasurement`.
6. **Routes:** `/targets`, `/targets/{id}` *(Kế hoạch Phase 13)*.
7. **Controllers:** `SalesTargetController`.
8. **Services:** `TargetMeasurementCalculator`.
9. **Actions:** `CreateSalesTargetAction`, `AllocateTargetAction`, `RecalculateTargetProgressAction`.
10. **Jobs:** `RecalculateActiveTargetsJob`.
11. **Events:** `TargetAchieved`, `TargetMilestoneReached`.
12. **Listeners:** `RecalculateTargetOnLedgerEventListener`.
13. **State Machine:** `draft` -> `active` -> `closed` | `cancelled`.
14. **Frontend components:** Bảng theo dõi Mục tiêu với thanh tiến độ (Progress Bar gọn + tỷ lệ % tabular), Breakdown theo tháng/nhân viên/nhóm hàng.
15. **Validation:** `end_date >= start_date`; `target_value >= 0`; tổng `allocations` không vượt `target_value` (hoặc cảnh báo nếu cấu hình cộng dồn).
16. **Công thức:** `attainment_rate = (target_value > 0) ? round(actual_value / target_value * 100, 2) : 0`.
17. **Module phụ thuộc:** `SALES_RECOGNITION`, `ORDER`, `PAYMENT`, `CUSTOMER`, `LEAD`, `OPPORTUNITY`, `ACTIVITY`, `REPORT`.
18. **Edge cases:** Đơn hàng ghi nhận doanh số tháng 11 nhưng khách trả hàng vào tháng 12 -> cập nhật KPI đúng theo chính sách kỳ ghi nhận đã thống nhất.
19. **Test cases:** `TC-REP-01..04`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 13).
21. **Các vấn đề đã biết:** Chưa có.
