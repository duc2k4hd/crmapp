# Context Phân Hệ: Xác Thực & Phân Quyền (`AUTH_CONTEXT.md`)

1. **Mục tiêu:** Bảo vệ toàn bộ CRM App bằng xác thực riêng tư (không mở đăng ký công khai), hỗ trợ 2FA và chuẩn bị sẵn cấu trúc phân quyền đa nhân sự.
2. **Phạm vi chức năng:** Đăng nhập, Đăng xuất, Remember me, Quên/Đặt lại mật khẩu, Đổi mật khẩu, 2FA (TOTP + Recovery codes), Quản lý phiên thiết bị, Đăng xuất thiết bị khác, Cấu trúc `departments` & phân quyền nền.
3. **Nghiệp vụ:** Giai đoạn 1 chỉ Admin vận hành nhưng mọi bản ghi nghiệp vụ gắn `owner_id`/`created_by`/`updated_by`/`department_id`. Tắt mọi route đăng ký công khai.
4. **Trường dữ liệu:** `users` (`id`, `name`, `email`, `password`, `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, `department_id`, `role`, `is_active`, `last_login_at`), `departments`, `sessions`, `user_settings`.
5. **Database relationships:** `User` belongsTo `Department`; `User` hasMany `Session`, `UserSetting`.
6. **Routes:** `/login`, `/logout`, `/forgot-password`, `/reset-password`, `/two-factor-challenge`, `/profile/security` *(Kế hoạch Phase 1)*.
7. **Controllers:** `AuthenticatedSessionController`, `PasswordResetController`, `TwoFactorController`, `SessionManagementController` *(Kế hoạch Phase 1)*.
8. **Services:** `TwoFactorService`, `SessionSecurityService` *(Kế hoạch Phase 1)*.
9. **Actions:** `LoginAction`, `EnableTwoFactorAction`, `RevokeOtherSessionsAction` *(Kế hoạch Phase 1)*.
10. **Jobs:** Không bắt buộc; gửi mail reset mật khẩu qua Queue.
11. **Events:** `UserLoggedIn`, `UserLoggedOut`, `TwoFactorEnabled`, `PasswordChanged`.
12. **Listeners:** `RecordAuthAuditListener`.
13. **State Machine:** Trạng thái tài khoản `active` <-> `locked`/`inactive`.
14. **Frontend components:** Màn hình Đăng nhập tối giản Light Mode, trang Xác thực 2 lớp, bảng Phiên đăng nhập trong Cài đặt bảo mật.
15. **Validation:** Rate limit đăng nhập (5 lần/phút/IP+email), độ phức tạp mật khẩu, mã TOTP 6 số chính xác theo cửa sổ thời gian.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `AUDIT`, `SETTINGS`, `NOTIFICATION`.
18. **Edge cases:** Khóa brute-force, thu hồi session khi đổi mật khẩu, không dùng lại recovery code đã tiêu thụ, không lộ email tồn tại khi quên mật khẩu.
19. **Test cases:** `TC-AUTH-01..06` (xem [TEST_MATRIX.md](../TEST_MATRIX.md)).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 1)` — Đã hoàn tất `TotpService`, `LoginRequest`, `AuthenticatedSessionController`, `PasswordResetController`, `TwoFactorChallengeController`, `SecurityController`, middleware `EnsureUserIsActive` & `EnsureTwoFactorVerified`, các view `auth/*` & `security/index`, và kiểm thử qua `AuthAndSecurityTest`, `TwoFactorAuthTest`.
21. **Các vấn đề đã biết:** Phân quyền nhiều vai trò (RBAC chi tiết ngoài Admin) sẽ mở rộng khi triển khai đa nhân sự.
