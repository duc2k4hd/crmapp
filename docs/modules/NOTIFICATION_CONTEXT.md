# Context Phân Hệ: Thông Báo Tự Động & Trung Tâm Thông Báo (`NOTIFICATION_CONTEXT.md`)

1. **Mục tiêu:** Đảm bảo người dùng nắm bắt kịp thời việc cần làm qua Trung tâm thông báo trong app, Email tổng hợp buổi sáng (08:00), cuối ngày (22:00) và nhắc trước thời hạn mà không gây spam hay gửi trùng.
2. **Phạm vi chức năng:** Trung tâm thông báo (chưa đọc/đã đọc/đánh dấu tất cả/lọc loại/lưu trữ/link drill-down), Cấu hình tùy chọn thông báo, Email tổng hợp sáng & tối, Nhắc trước hạn (7/3/1/0 ngày & quá hạn) cho Báo giá/Hợp đồng/Giao hàng/Thanh toán/Bảo hành/Lịch hẹn/Nhiệm vụ, Nhật ký gửi (`notification_deliveries`) & chống gửi trùng.
3. **Nghiệp vụ:** Dùng email tổng hợp thay vì gửi hàng chục email rời rạc. Không gửi bù hàng loạt thông báo lỗi thời sau khi server downtime (cửa sổ hợp lệ + reconciliation). Gửi SMTP qua Queue, tuyệt đối không gửi đồng bộ trong HTTP request nghiệp vụ. Không tự sửa hạn đơn hàng/báo giá/thanh toán khi gửi nhắc nhở.
4. **Trường dữ liệu:** `notifications`, `notification_preferences` (`user_id`, `channel`, `event_type`, `is_enabled`, `lead_days_json`), `notification_deliveries` (`notification_id`, `channel`, `recipient`, `idempotency_key`, `status`, `attempts`, `sent_at`, `error_message`), `email_templates`, `email_logs`, `scheduler_runs`.
5. **Database relationships:** `Notification` morphTo `notifiable` (`User`); `NotificationDelivery` belongsTo `Notification`.
6. **Routes:** `/notifications`, `/notifications/mark-all-read`, `/settings/notifications` *(Kế hoạch Phase 1 & 14)*.
7. **Controllers:** `NotificationController`, `NotificationPreferenceController`.
8. **Services:** `MorningEveningDigestBuilder`, `NotificationDeduplicator`.
9. **Actions:** `SendDigestNotificationAction`, `MarkNotificationsReadAction`.
10. **Jobs:** `crmapp:send-morning-summary`, `crmapp:send-evening-summary`, `crmapp:reconcile-notifications`, `SendQueuedNotificationEmailJob`.
11. **Events:** `NotificationDispatched`, `NotificationDeliveryFailed`.
12. **Listeners:** `LogNotificationDeliveryListener`.
13. **State Machine:** `notification_deliveries.status`: `pending` -> `sent` | `failed` -> `abandoned` | `skipped_stale`.
14. **Frontend components:** Chuông thông báo Topbar với badge số chưa đọc, Popover danh sách gần đây & trang Trung tâm thông báo.
15. **Validation:** Unique `idempotency_key` trên `notification_deliveries` (VD: `morning_digest:user_1:2026-12-02`).
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `AUTH`, `ACTIVITY`, `LEAD`, `OPPORTUNITY`, `QUOTATION`, `ORDER`, `CONTRACT`, `DELIVERY`, `RECEIVABLE`, `WARRANTY`, `SUPPORT`.
18. **Edge cases:** Server sập lúc 07:50 đến 19:00 mới khởi động lại -> KHÔNG gửi email buổi sáng của 08:00 khi đã sang tối; không gửi email cuối ngày nếu không có đầu việc tồn đọng nào.
19. **Test cases:** Thuộc `TC-AUTO-*`.
20. **Trạng thái phát triển:** `Đang triển khai (Trung tâm thông báo Phase 1)` — Đã hoàn tất bảng `notifications`, `scheduler_runs`, `NotificationController`, view `notifications/index` và badge thông báo trên Topbar Shell. Các job nhắc việc, email tổng hợp sáng/tối và delivery logs sẽ triển khai ở Phase 14.
21. **Các vấn đề đã biết:** Cần cấu hình đúng `APP_TIMEZONE` và timezone hiển thị `Asia/Ho_Chi_Minh` cho Scheduler 08:00 / 22:00.
