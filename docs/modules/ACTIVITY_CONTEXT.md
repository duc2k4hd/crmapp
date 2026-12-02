# Context Phân Hệ: Hoạt Động (`ACTIVITY_CONTEXT.md`)

1. **Mục tiêu:** Quản lý tập trung mọi tương tác và công việc chăm sóc khách hàng (Nhiệm vụ, Cuộc gọi, Email, Lịch hẹn, Cuộc họp, Gặp trực tiếp, Ghi chú, Nhắc việc định kỳ).
2. **Phạm vi chức năng:** CRUD Hoạt động, gắn đa đối tượng qua `activity_relations` không nhân bản bản ghi, chế độ xem Hôm nay/Ngày mai/Sắp tới/Quá hạn/Đã hoàn thành/Lịch/Kanban/Checklist, tách `planned_date` và `due_date`, hiển thị Timeline thống nhất có lọc theo loại.
3. **Nghiệp vụ:** Công việc chưa xong có thể dời `planned_date` sang ngày tiếp theo nhưng **không tự sửa `due_date` gốc** để bảo toàn chỉ số đúng hạn. Nút gọi điện `tel:` phải ghi rõ là mở ứng dụng thiết bị nếu chưa tích hợp VoIP thật.
4. **Trường dữ liệu:** `activities` (`type`, `title`, `description`, `outcome`, `next_action`, `priority`, `status`, `planned_date`, `due_date`, `started_at`, `ended_at`, `completed_at`, `duration_seconds`, `call_direction`, `phone_number`, `owner_id`, `assigned_to`, `is_recurring`, `recurring_rule`, `version`), `activity_relations` (`activity_id`, `relatable_type`, `relatable_id`), `activity_reminders`, `notes`.
5. **Database relationships:** `Activity` hasMany `ActivityRelation`, `ActivityReminder`; morphMany `Attachment`.
6. **Routes:** `/activities`, `/tasks`, `/calendar` *(Kế hoạch Phase 3)*.
7. **Controllers:** `ActivityController`, `CalendarController`.
8. **Services:** `TimelineAggregationService`, `ActivityReminderService`.
9. **Actions:** `CreateActivityAction`, `CompleteActivityAction`, `ReschedulePlannedDateAction`.
10. **Jobs:** `ProcessActivityRemindersJob`.
11. **Events:** `ActivityCompleted`, `CallLogged`.
12. **Listeners:** `UpdateLastCareTimestampListener` (cập nhật `last_care_at` trên Lead/Customer).
13. **State Machine:** `pending` -> `in_progress` -> `completed` | `cancelled` (hoặc `missed` cho lịch hẹn/cuộc gọi).
14. **Frontend components:** Trang Công Việc Hôm Nay, Lịch làm việc (Calendar view), Modal Log Call / Lịch hẹn nhanh từ Customer 360, Timeline component có filter.
15. **Validation:** `due_date >= started_at` nếu có; `duration_seconds >= 0`.
16. **Công thức:** `overdue = (status NOT IN (completed, cancelled) AND due_date < NOW())`.
17. **Module phụ thuộc:** `LEAD`, `CUSTOMER`, `CONTACT`, `OPPORTUNITY`, `QUOTATION`, `ORDER`, `NOTIFICATION`.
18. **Edge cases:** Một cuộc họp liên quan cả Khách hàng, 2 Liên hệ và 1 Cơ hội chỉ tạo 1 bản ghi `activities` và 4 dòng `activity_relations`.
19. **Test cases:** `TC-ACT-01..07`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 3)` — Đã hoàn tất `activities`, `activity_relations`, `activity_reminders`, `CreateActivityAction`, `RescheduleActivityPlannedDateAction`, `ActivityController`, màn hình Công việc (`/tasks`), Lịch tháng (`/calendar`), Timeline trên Customer 360 & Cơ hội, và kiểm thử qua `OpportunityAndActivityTest`.
21. **Các vấn đề đã biết:** Job gửi nhắc việc tự động (`crmapp:process-activity-reminders`) sẽ nối ở Phase 14.
