# Context Phân Hệ: Sao Lưu & Khôi Phục Dữ Liệu (`BACKUP_CONTEXT.md`)

1. **Mục tiêu:** Bảo vệ toàn diện dữ liệu database, chứng từ, tài liệu, hình ảnh, audit logs và thiết lập của CRM App với quy trình sao lưu mã hóa và khôi phục có kiểm chứng toàn vẹn.
2. **Phạm vi chức năng:** Backup thủ công & tự động theo lịch (`crmapp:backup`), mã hóa file backup, sinh & kiểm tra checksum (SHA-256), quản lý chính sách retention, hỗ trợ đồng bộ bản sao ra lưu trữ ngoài server chính (S3/off-site disk), quy trình Restore có xác thực lại + kiểm tra schema version + auto-backup trước khi restore + kiểm tra toàn vẹn sau restore.
3. **Nghiệp vụ:** Tuyệt đối **không** lưu file backup trong thư mục `public/` truy cập web trực tiếp. Không tự động restore đè lên production. Trước khi restore phải tạo snapshot hiện tại, xác thực mật khẩu/2FA Admin và yêu cầu xác nhận rõ ràng. Sau restore phải chạy kiểm tra toàn vẹn (quan hệ FK, công nợ, tồn kho, doanh số, rebuild projection nếu cần).
4. **Trường dữ liệu:** `backup_records` (`code`, `backup_type` [full/db/files], `storage_disk`, `file_path`, `size_bytes`, `checksum_sha256`, `is_encrypted`, `schema_version`, `status`, `created_by`, `verified_at`, `expires_at`).
5. **Database relationships:** `BackupRecord` belongsTo `User`.
6. **Routes:** `/backups`, `/backups/run`, `/backups/{id}/download`, `/backups/{id}/verify` *(Kế hoạch Phase 18)*.
7. **Controllers:** `BackupController`.
8. **Services:** `DatabaseDumpService`, `ArchiveEncryptionService`, `PostRestoreIntegrityVerifier`.
9. **Actions:** `CreateBackupAction`, `VerifyBackupChecksumAction`, `RestoreBackupAction` (chỉ chạy CLI có xác nhận hoặc luồng admin bảo vệ nghiêm ngặt).
10. **Jobs:** `RunScheduledBackupJob`, `PruneExpiredBackupsJob`.
11. **Events:** `BackupCompleted`, `BackupFailed`, `RestoreCompleted`.
12. **Listeners:** `NotifyAdminOnBackupStatusListener`.
13. **State Machine:** `running` -> `completed` -> `verified` | `failed` | `expired`.
14. **Frontend components:** Trang Quản lý Sao lưu trong Cài đặt Hệ thống (danh sách bản sao lưu, trạng thái checksum, nút Sao lưu ngay & Tải về bảo mật).
15. **Validation:** Kiểm tra chữ ký checksum SHA-256 và tương thích `migrations` schema trước khi cho phép restore.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `AUTH`, `AUDIT`, `SETTINGS`, `NOTIFICATION`, `INVENTORY`, `RECEIVABLE`, `SALES_RECOGNITION`.
18. **Edge cases:** Ổ đĩa đầy khi đang dump DB -> bắt lỗi, xóa file tạm dở dang, báo cảnh báo ngay cho Admin; restore bản backup cũ thiếu cột mới -> chặn ngay ở bước kiểm tra `schema_version`.
19. **Test cases:** Kiểm thử tạo backup, verify checksum và restore thử trên database staging ở Phase 18.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 18).
21. **Các vấn đề đã biết:** Cần cấu hình dung lượng & đường dẫn `mysqldump` phù hợp với môi trường Windows/Linux khi triển khai.
