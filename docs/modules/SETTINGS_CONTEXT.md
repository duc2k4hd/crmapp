# Context Phân Hệ: Cài Đặt Hệ Thống (`SETTINGS_CONTEXT.md`)

1. **Mục tiêu:** Quản lý tập trung toàn bộ cấu hình doanh nghiệp, quy tắc bán hàng/tính tiền/doanh số/công nợ, danh mục CRM, cấu hình hệ thống và tùy chọn giao diện.
2. **Phạm vi chức năng:** 5 nhóm cài đặt: (1) Thông tin doanh nghiệp (Tên, viết tắt, logo, favicon, MST, địa chỉ, hotline, email, website, tài khoản thanh toán, đại diện); (2) Bán hàng (quy tắc sinh mã, tiền tệ, tỷ giá, thuế suất, precision/làm tròn, thời hạn báo giá, điều khoản, giá sàn, chính sách ghi doanh số, nguồn ghi nhận công nợ, hạn mức nợ); (3) CRM (nguồn, nhóm KH, loại KH, ngành nghề, lý do thua, quy trình bán hàng, loại hoạt động, tag); (4) Hệ thống (SMTP, Queue, Scheduler, Email templates, API/Integration, Backup, Retention, Logging); (5) Giao diện (Compact Mode, Sidebar thu gọn, Saved Views, Light Mode).
3. **Nghiệp vụ:** Không đưa secrets (SMTP password, API secret) xuống HTML/JS frontend. Các thiết lập ảnh hưởng cách tính tiền, làm tròn hoặc báo cáo phải gắn version hoặc áp dụng cho chứng từ mới, **không âm thầm viết lại số liệu chứng từ lịch sử**. Quản lý tập trung website, domain (`https://crmapp.id.vn`), timezone (`Asia/Ho_Chi_Minh`), locale (`vi`), currency (`VND`).
4. **Trường dữ liệu:** `settings` (`group`, `key`, `value_json`, `is_encrypted`, `version`, `updated_by`, `updated_at`), `number_sequences` (`scope_key`, `prefix`, `date_format`, `padding`, `current_number`, `period_key`), `tags`, `taggables`, `saved_views`, `saved_filters`.
5. **Database relationships:** `UserSetting` belongsTo `User`.
6. **Routes:** `/settings`, `/settings/{group}`, `/settings/number-sequences` *(Kế hoạch Phase 1)*.
7. **Controllers:** `SettingsController`, `NumberSequenceController`.
8. **Services:** `AppSettingsService`, `NumberSequenceGenerator`.
9. **Actions:** `UpdateSettingsGroupAction`, `GenerateNextDocumentCodeAction`.
10. **Jobs:** Không bắt buộc.
11. **Events:** `SettingsUpdated`.
12. **Listeners:** `AuditSettingsChangeListener`, `InvalidateSettingsCacheListener`.
13. **State Machine:** Không áp dụng.
14. **Frontend components:** Trang Cài đặt chia 2 cột (Sidebar danh mục cài đặt trái + Form cài đặt phải gọn gàng), Giao diện preview format mã chứng từ & định dạng tiền/ngày.
15. **Validation:** Validate đúng kiểu từng key cấu hình; che giá trị encrypted khi hiển thị lại (`********`), chỉ ghi đè secret nếu người dùng nhập giá trị mới.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** Toàn hệ thống.
18. **Edge cases:** Hai request đồng thời sinh mã `DH-2026-000001` -> `NumberSequenceGenerator` dùng `lockForUpdate()` đảm bảo 100% tuần tự không trùng.
19. **Test cases:** Kiểm tra ngay từ Phase 1.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 1)` — Đã hoàn tất `config/crm.php`, `AppSettingsService`, `NumberSequenceGenerator`, `SettingsController`, view `settings/index`, migration `settings` & `number_sequences` & `user_settings`, và kiểm thử qua `SettingsAndSequenceTest`.
21. **Các vấn đề đã biết:** Nhóm cài đặt SMTP/Integration secrets và danh mục CRM động sẽ mở rộng thêm tại Phase 2 và Phase 14–15.
