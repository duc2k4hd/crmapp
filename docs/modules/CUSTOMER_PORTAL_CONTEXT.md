# Context Phân Hệ: Cổng Thông Tin Khách Hàng (`CUSTOMER_PORTAL_CONTEXT.md`)

1. **Mục tiêu:** Cung cấp cổng truy cập tách biệt (tùy chọn bật ở giai đoạn nâng cao) để khách hàng hoặc đại lý xem báo giá được chia sẻ, phản hồi báo giá, theo dõi đơn hàng/giao hàng/bảo hành và gửi yêu cầu hỗ trợ.
2. **Phạm vi chức năng:** Đăng nhập riêng (`customer_portal_accounts`), xem/phản hồi báo giá, xem đơn hàng & tiến độ giao hàng, gửi yêu cầu đặt hàng (chờ CRM xác nhận), xem công nợ/chứng từ được cấp quyền, tra cứu bảo hành theo serial, gửi Ticket hỗ trợ.
3. **Nghiệp vụ:** Tách guard xác thực (`portal`) hoàn toàn khỏi Admin. Không dùng ID tăng dần làm token bảo mật; link chia sẻ phải dùng token ngẫu nhiên đủ entropy, có thời hạn, phạm vi rõ ràng và thu hồi được. Yêu cầu đặt hàng từ Portal **không** tự tạo đơn đã xác nhận hay tự ghi doanh số mà phải vào hàng đợi xác nhận nội bộ CRM. Tắt mặc định nếu doanh nghiệp chỉ vận hành CRM nội bộ.
4. **Trường dữ liệu:** `customer_portal_accounts` (`customer_id`, `contact_id`, `email`, `password`, `is_active`, `allowed_scopes_json`, `last_login_at`), `portal_share_tokens` (`token_hash`, `resource_type`, `resource_id`, `expires_at`, `revoked_at`).
5. **Database relationships:** `CustomerPortalAccount` belongsTo `Customer`, `Contact`.
6. **Routes:** `/portal/login`, `/portal/dashboard`, `/portal/quotations`, `/portal/orders`, `/portal/warranties`, `/portal/tickets`, `/q/{token}` *(Kế hoạch Phase 16)*.
7. **Controllers:** `Portal\AuthController`, `Portal\QuotationController`, `Portal\OrderController`, `Portal\SupportController`.
8. **Services:** `PortalAccessScopeService`.
9. **Actions:** `SubmitPortalOrderRequestAction`, `RespondQuotationFromPortalAction`.
10. **Jobs:** `SendPortalInvitationJob`.
11. **Events:** `PortalOrderRequestSubmitted`, `PortalQuotationResponded`.
12. **Listeners:** `NotifySalesOwnerOnPortalActionListener`.
13. **State Machine:** Tài khoản portal `active` <-> `suspended`; token chia sẻ `active` -> `expired` | `revoked`.
14. **Frontend components:** Giao diện Portal tinh gọn tách biệt hoàn toàn khỏi Shell Admin, noindex, nofollow.
15. **Validation:** Policy kiểm tra tuyệt đối `resource.customer_id === auth('portal')->user()->customer_id`.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `CUSTOMER`, `QUOTATION`, `ORDER`, `DELIVERY`, `RECEIVABLE`, `SUPPORT`, `WARRANTY`, `DISTRIBUTOR`.
18. **Edge cases:** Khách A thử đoán ID đơn hàng của Khách B trên URL `/portal/orders/102` -> bắt buộc trả 403/404; thu hồi link báo giá cũ ngay khi phát hành revision mới nếu cấu hình yêu cầu.
19. **Test cases:** `TC-EXT-08..10`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 16; mặc định tắt cho tới khi người dùng cần).
21. **Các vấn đề đã biết:** Chưa có.
