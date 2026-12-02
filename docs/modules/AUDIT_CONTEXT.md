# Context Phân Hệ: Lịch Sử Hoạt Động & Audit Log (`AUDIT_CONTEXT.md`)

1. **Mục tiêu:** Lưu vết đầy đủ, bất biến và có thể truy xuất mọi hành động quan trọng trong hệ thống từ CRM đến tài chính, kho vận và tự động hóa.
2. **Phạm vi chức năng:** Ghi log tạo/sửa/xóa mềm/khôi phục, gộp trùng, chuyển đổi tiềm năng, chuyển giai đoạn cơ hội, thay đổi giá/chiết khấu, gửi báo giá, tạo/xác nhận/hủy đơn hàng, phê duyệt, ghi/hủy doanh số, xuất/nhập kho, giao hàng, hóa đơn, thanh toán, điều chỉnh công nợ, trả hàng, workflow, đồng bộ dữ liệu.
3. **Nghiệp vụ:** Không log mật khẩu, token, OTP, recovery codes, API secrets. Không cho phép xóa hoặc sửa bản ghi `audit_logs` từ giao diện người dùng (đặc biệt audit tài chính). Hỗ trợ `correlation_id` để gom toàn bộ các tác động phụ phát sinh trong cùng một thao tác nghiệp vụ.
4. **Trường dữ liệu:** `audit_logs` (`id`, `actor_type`, `actor_id`, `action`, `entity_type`, `entity_id`, `old_values_json`, `new_values_json`, `reason`, `correlation_id`, `source` [web/api/cli/workflow/sync], `ip_address`, `user_agent`, `created_at`).
5. **Database relationships:** `AuditLog` morphTo `actor` (`User`), morphTo `entity`.
6. **Routes:** `/audit-logs`, `/audit-logs/{entityType}/{entityId}` *(Kế hoạch Phase 1)*.
7. **Controllers:** `AuditLogController`.
8. **Services:** `AuditLoggerService`, `SensitiveFieldRedactor`.
9. **Actions:** `RecordAuditLogAction`.
10. **Jobs:** `PruneExpiredNonFinancialAuditLogsJob` (theo chính sách retention cấu hình).
11. **Events:** Lắng nghe Domain Events toàn hệ thống.
12. **Listeners:** Các Audit Listeners theo module.
13. **State Machine:** Append-only (chỉ ghi thêm, không sửa/xóa).
14. **Frontend components:** Trang Nhật ký hệ thống có bộ lọc theo Người thực hiện/Phân hệ/Hành động/Thời gian/Correlation ID, Tab "Lịch sử thay đổi" dạng diff trực quan trên từng màn hình chi tiết.
15. **Validation:** Danh sách field nhạy cảm bị redact (`password`, `secret`, `token`, `two_factor_*`, `credentials_*`).
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** Toàn hệ thống.
18. **Edge cases:** Một transaction chuyển đổi Lead tạo 1 Khách hàng, 1 Liên hệ, 1 Cơ hội và cập nhật 1 Lead -> tất cả dùng chung 1 `correlation_id` để truy vết trọn vẹn.
19. **Test cases:** Kiểm tra tự động trong toàn bộ các suite test Phase 1–18.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 1)` — Đã hoàn tất migration `audit_logs`, model `AuditLog`, `AuditLoggerService` (tự redact trường nhạy cảm), `AuditLogController`, view `audit-logs/index` dùng `<x-crm.data-table>`, và kiểm thử qua `AuditAndSearchAndProtectedFileTest`.
21. **Các vấn đề đã biết:** Job dọn dẹp log phi tài chính theo retention sẽ bổ sung ở Phase 14.
