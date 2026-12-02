# Context Phân Hệ: Hỗ Trợ Khách Hàng / Ticket (`SUPPORT_CONTEXT.md`)

1. **Mục tiêu:** Tiếp nhận, phân loại, xử lý và đo lường SLA cho mọi yêu cầu hỗ trợ, khiếu nại, kỹ thuật, đổi trả hoặc bảo hành từ khách hàng.
2. **Phạm vi chức năng:** CRUD Ticket, trao đổi nội bộ & phản hồi khách hàng (`ticket_messages`), đính kèm chứng từ, theo dõi SLA (First Response Time, Resolution Time), mở lại ticket, liên kết Đơn hàng/Sản phẩm/Serial/Bảo hành/Trả hàng.
3. **Nghiệp vụ:** Không tự đánh dấu `resolved` chỉ vì vừa gửi một tin nhắn phản hồi (cần xác nhận giải quyết rõ ràng). Hỗ trợ mở lại ticket sau khi đã đóng; lưu mốc thời gian `first_responded_at` và `resolved_at` chính xác phục vụ báo cáo SLA.
4. **Trường dữ liệu:** `support_tickets` (`code`, `customer_id`, `contact_id`, `order_id`, `product_id`, `serial_number`, `ticket_type`, `subject`, `description`, `priority`, `severity`, `assigned_to`, `sla_policy_id`, `first_response_due_at`, `first_responded_at`, `resolution_due_at`, `resolved_at`, `closed_at`, `reopen_count`, `satisfaction_score`, `status`, `resolution_summary`, `version`), `ticket_messages` (`ticket_id`, `sender_type`, `sender_id`, `is_internal_note`, `body`).
5. **Database relationships:** `SupportTicket` belongsTo `Customer`, `Contact`, `Order`, `Product`, `User`; hasMany `TicketMessage`; morphMany `Attachment`.
6. **Routes:** `/support-tickets`, `/support-tickets/{id}/reply`, `/support-tickets/{id}/resolve`, `/support-tickets/{id}/reopen` *(Kế hoạch Phase 11)*.
7. **Controllers:** `SupportTicketController`.
8. **Services:** `TicketSlaService`.
9. **Actions:** `CreateTicketAction`, `ReplyTicketAction`, `ResolveTicketAction`, `ReopenTicketAction`.
10. **Jobs:** `CheckTicketSlaBreachesJob`.
11. **Events:** `TicketCreated`, `TicketFirstResponded`, `TicketSlaBreached`, `TicketResolved`.
12. **Listeners:** `NotifySlaBreachListener`.
13. **State Machine:** `new` -> `pending` -> `in_progress` <-> `waiting_customer` | `waiting_internal` -> `resolved` -> `closed` | `cancelled` (hỗ trợ reopen về `in_progress`).
14. **Frontend components:** Shared DataTable Ticket với chỉ báo SLA (còn hạn/sắp trễ/quá hạn), Thread hội thoại tách rõ Ghi chú nội bộ và Phản hồi khách.
15. **Validation:** Bắt buộc `resolution_summary` khi chuyển `resolved`; nội dung note nội bộ không bao giờ gửi ra Portal khách hàng.
16. **Công thức:** `first_response_sla_met = (first_responded_at <= first_response_due_at)`.
17. **Module phụ thuộc:** `CUSTOMER`, `CONTACT`, `ORDER`, `PRODUCT`, `WARRANTY`, `SALES_RETURN`, `NOTIFICATION`, `CUSTOMER_PORTAL`.
18. **Edge cases:** Thời gian chờ khách phản hồi (`waiting_customer`) có tạm dừng đồng hồ SLA hay không cần cấu hình tường minh trong `TicketSlaService`.
19. **Test cases:** `CustomerCareTest` (`TC-CARE-07..08`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 11)`.
21. **Các vấn đề đã biết:** Chưa có.
