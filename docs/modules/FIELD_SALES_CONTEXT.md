# Context Phân Hệ: Đi Tuyến / Field Sales (`FIELD_SALES_CONTEXT.md`)

1. **Mục tiêu:** Hỗ trợ nhân viên kinh doanh thị trường quản lý tuyến bán hàng, lịch ghé thăm khách hàng, Check-in/Check-out và ghi nhận đơn hàng/kết quả tại điểm bán.
2. **Phạm vi chức năng:** Phân khách hàng theo khu vực & tuyến (`sales_routes`), Lộ trình chăm sóc định kỳ, Lịch ghé thăm, Check-in/Check-out, Thời gian ghé thăm, Kết quả trao đổi, Hình ảnh đính kèm, Đơn hàng phát sinh, Lý do không ghé, Báo cáo tuyến.
3. **Nghiệp vụ:** Chỉ sử dụng tọa độ GPS khi người dùng cấp quyền rõ ràng; không theo dõi vị trí nền liên tục ngoài lúc Check-in/Check-out. Nếu bị từ chối quyền GPS, cho phép check-in thủ công và **gắn nhãn nguồn `manual_no_gps`** (không tuyên bố GPS xác nhận tuyệt đối vị trí thực tế).
4. **Trường dữ liệu:** `sales_routes` (`code`, `name`, `territory`, `owner_id`, `schedule_days_json`, `is_active`), `route_customers` (`route_id`, `customer_id`, `visit_order`), `route_visits` (`route_id`, `customer_id`, `user_id`, `planned_date`, `checkin_at`, `checkout_at`, `duration_minutes`, `checkin_lat`, `checkin_lng`, `location_source` [gps/manual_no_gps], `visit_status` [planned/checked_in/completed/skipped], `skip_reason`, `outcome_notes`, `order_id`).
5. **Database relationships:** `SalesRoute` belongsTo `User`; belongsToMany `Customer`; hasMany `RouteVisit`.
6. **Routes:** `/field-sales/routes`, `/field-sales/visits`, `/field-sales/visits/{id}/checkin`, `/field-sales/visits/{id}/checkout` *(Kế hoạch Phase 16 & 17)*.
7. **Controllers:** `FieldSalesRouteController`, `RouteVisitController`.
8. **Services:** `RouteVisitReportService`.
9. **Actions:** `CheckInRouteVisitAction`, `CheckOutRouteVisitAction`, `SkipRouteVisitAction`.
10. **Jobs:** `GenerateDailyRouteVisitsJob`.
11. **Events:** `RouteVisitCheckedIn`, `RouteVisitCompleted`.
12. **Listeners:** `LogActivityFromRouteVisitListener`.
13. **State Machine:** `planned` -> `checked_in` -> `completed` | `skipped`.
14. **Frontend components:** Giao diện Mobile Route Timeline, Nút Check-in/Check-out kích thước >= 44x44px, Form chụp ảnh & lên đơn nhanh tại điểm bán.
15. **Validation:** Bắt buộc `skip_reason` nếu đánh dấu `skipped`; `checkout_at >= checkin_at`.
16. **Công thức:** `route_coverage_rate = completed_visits / planned_visits * 100%`.
17. **Module phụ thuộc:** `CUSTOMER`, `ACTIVITY`, `ORDER`, `PWA`, `REPORT`.
18. **Edge cases:** Mất mạng khi đang ở ngoài thị trường -> hàng đợi cục bộ có idempotency key (chỉ bật nếu triển khai offline sync an toàn ở Phase 17).
19. **Test cases:** `TC-EXT-06..07`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 16–17).
21. **Các vấn đề đã biết:** Ảnh chụp điểm bán lưu tại `/storage/app/public/protected/attachments/`.
