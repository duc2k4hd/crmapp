# Context Phân Hệ: Liên Hệ (`CONTACT_CONTEXT.md`)

1. **Mục tiêu:** Quản lý chi tiết các cá nhân liên hệ thuộc khách hàng doanh nghiệp/tổ chức và lịch sử vai trò công tác của họ.
2. **Phạm vi chức năng:** CRUD Liên hệ, gắn nhiều liên hệ cho một khách hàng (hoặc một liên hệ chuyển công ty qua bảng `customer_contacts`), đánh dấu người đại diện/nhận hóa đơn/nhận hàng, lưu trạng thái nghỉ việc, lọc liên hệ theo khách hàng trên Báo giá/Đơn hàng.
3. **Nghiệp vụ:** Không xóa liên hệ khi họ nghỉ việc tại công ty khách hàng (chỉ chuyển trạng thái `resigned` trên quan hệ `customer_contacts` và giữ nguyên chứng từ lịch sử đã chọn họ). Khi đổi khách hàng trên form Báo giá/Đơn hàng, tự kiểm tra và xóa chọn liên hệ nếu không thuộc khách hàng mới.
4. **Trường dữ liệu:** `contacts` (`code`, `salutation`, `full_name`, `job_title`, `department_name`, `phone`, `normalized_phone`, `personal_email`, `work_email`, `address`, `birthday`, `decision_role`, `owner_id`, `status`, `notes`, `version`), `customer_contacts` (`customer_id`, `contact_id`, `is_primary`, `is_representative`, `is_invoice_recipient`, `is_delivery_recipient`, `employment_status`, `started_at`, `ended_at`).
5. **Database relationships:** `Contact` belongsToMany `Customer` qua `customer_contacts`; morphMany `Activity`, `Note`, `Tag`.
6. **Routes:** `/contacts`, `/customers/{customer}/contacts` *(Kế hoạch Phase 2)*.
7. **Controllers:** `ContactController`.
8. **Services:** `ContactDuplicateService`.
9. **Actions:** `CreateContactAction`, `MarkContactResignedAction`, `MergeContactsAction`.
10. **Jobs:** `ImportContactsJob`.
11. **Events:** `ContactCreated`, `ContactEmploymentChanged`.
12. **Listeners:** `AuditContactChangeListener`.
13. **State Machine:** `active` <-> `resigned` / `inactive`.
14. **Frontend components:** Shared DataTable Liên hệ, Tab Liên hệ trong Customer 360, Selector Liên hệ lọc động theo `customer_id`.
15. **Validation:** Ít nhất Họ tên + 1 kênh liên lạc; chặn gắn trùng cặp `(customer_id, contact_id)` đang active.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `CUSTOMER`, `LEAD`, `QUOTATION`, `ORDER`, `ACTIVITY`.
18. **Edge cases:** SĐT tổng đài dùng chung của nhiều nhân viên cùng công ty không bị chặn nhầm là trùng tuyệt đối khi tạo liên hệ cùng khách hàng.
19. **Test cases:** `TC-CONT-01..06`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 2)` — Đã hoàn tất `contacts`, `customer_contacts`, `ContactController` (bao gồm `markResigned`), views `crm/contacts/*` và kiểm thử qua `CustomerAndContactAndMergeTest`.
21. **Các vấn đề đã biết:** Chưa có.
