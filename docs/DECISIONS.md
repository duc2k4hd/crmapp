# Nhật Ký Quyết Định Kiến Trúc (Architecture Decision Records - ADR)

---

## ADR-001: Kiến Trúc Modular Monolith Trên Laravel 13 + MySQL 9 InnoDB
- **Ngày:** 02/12/2026
- **Trạng thái:** Đã phê duyệt (Phase 0)
- **Bối cảnh:** CRM App cần liên kết chặt chẽ 46 phân hệ, yêu cầu ACID transaction xuyên module (chuyển đổi tiềm năng, chuyển báo giá thành đơn, giữ kho, ghi nhận sổ cái doanh số và công nợ).
- **Quyết định:** Dùng Modular Monolith trên Laravel 13.45 (PHP 8.4) thay vì microservices.
- **Hệ quả:** Tránh độ trễ mạng và lỗi phân tán; dễ tối ưu truy vấn bằng JOIN/composite index; vẫn giữ ranh giới module qua Domain folder, Action và Outbox events.

## ADR-002: Tách 7 Trục Trạng Thái Độc Lập Cho Đơn Hàng
- **Ngày:** 02/12/2026
- **Trạng thái:** Đã phê duyệt (Phase 0)
- **Bối cảnh:** Một đơn hàng có thể đã thanh toán nhưng chưa giao, đã giao một phần nhưng chưa xuất hóa đơn, hoặc đã ghi doanh số nhưng chưa thu tiền.
- **Quyết định:** Không dùng một cột `status` duy nhất; tách thành 7 cột (`order_status`, `approval_status`, `sales_status`, `delivery_status`, `invoice_status`, `payment_status`, `return_status`).
- **Hệ quả:** Loại bỏ hoàn toàn trạng thái mâu thuẫn; các trạng thái thực thi (`delivery`, `invoice`, `payment`, `return`) được đồng bộ bằng projection đối soát từ chứng từ con.

## ADR-003: Bắt Buộc Decimal Arithmetic & Phiên Bản Hóa Công Thức Tính Tiền
- **Ngày:** 02/12/2026
- **Trạng thái:** Đã phê duyệt (Phase 0)
- **Quyết định:** Mọi phép tính trên Báo giá, Đơn hàng, Hóa đơn, Trả hàng đi qua `PricingEngine` sử dụng `bcmath` (scale cao trung gian rồi làm tròn chuẩn), lưu `calculation_version` trên chứng từ. Tuyệt đối cấm `float`/`double`.

## ADR-004: Sổ Cái Bất Biến Cho Doanh Số & Tồn Kho
- **Ngày:** 02/12/2026
- **Trạng thái:** Đã phê duyệt (Phase 0)
- **Quyết định:** Không cho phép sửa trực tiếp số liệu tổng hợp. Mọi biến động tồn kho qua `stock_movements`; mọi biến động doanh số qua `sales_recognition_entries` và `sales_recognition_reversals` kèm `idempotency_key`.

## ADR-005: Private Auth & Sẵn Sàng Mở Rộng Đa Nhân Sự
- **Ngày:** 02/12/2026
- **Trạng thái:** Đã phê duyệt (Phase 0)
- **Quyết định:** Giai đoạn đầu chỉ Admin đăng nhập sử dụng (tắt đăng ký công khai), nhưng toàn bộ bảng nghiệp vụ đều có `owner_id`, `created_by`, `updated_by`, `assigned_to`, `department_id`, `approved_by`, `approved_at`.

## ADR-006: Assets Build Output Tại `/public/assets/` & Lưu Trữ Ảnh Có Bảo Vệ
- **Ngày:** 02/12/2026
- **Trạng thái:** Đã phê duyệt (Phase 0)
- **Quyết định:** Cấu hình Vite xuất build ra `public/assets/build` để toàn bộ tài nguyên tĩnh phục vụ trình duyệt nằm tập trung trong `/public/assets/`. File nhạy cảm đặt trong `/storage/app/public/protected/` hoặc private disk và phục vụ qua controller xác thực quyền, không symlink công khai.

## ADR-007: Phân Quyền 2 Lớp (RBAC + Data Scope) & Chống Rò Rỉ Dữ Liệu (DLP) Cho Đội Nhóm
- **Ngày:** 02/12/2026
- **Trạng thái:** Đã phê duyệt (Mở rộng Đội nhóm)
- **Bối cảnh:** Khi triển khai cho đội nhóm bán hàng, cần một tài khoản Toàn Quyền (`super_admin`) quản trị toàn bộ hệ thống và các vai trò nhân viên tách biệt hoàn toàn, ngăn nhân viên xem trộm dữ liệu đồng nghiệp (IDOR) hoặc xuất hàng loạt dữ liệu khách hàng ra ngoài (DLP).
- **Quyết định:** Triển khai hệ thống `roles`, `permissions`, `role_permissions` kết hợp cột `data_scope` (`all` / `department` / `own`), `can_export_data`, `mask_contact_info` và `users.role_id`, `users.must_change_password`. Mọi route kiểm tra cứng qua middleware `crm.permission`; mọi truy vấn dữ liệu lõi đi qua `DataScopeService`; mọi lần xuất CSV hoặc truy cập trái phép đều ghi `AuditLog`.
- **Hệ quả:** Tách biệt tuyệt đối Quản trị và Nhân viên; chống leo thang đặc quyền, chống khóa Super Admin gốc; tốc độ kiểm tra quyền tối ưu nhờ cache danh sách quyền theo `role_id` và tự hủy cache khi cập nhật vai trò.
