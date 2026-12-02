# Context Phân Hệ: Import & Export Dữ Liệu (`IMPORT_EXPORT_CONTEXT.md`)

1. **Mục tiêu:** Cho phép nhập và xuất dữ liệu quy mô lớn (Excel/CSV/JSON/PDF, mục tiêu kiểm thử lên đến 1.000.000 dòng) an toàn, không timeout, không tràn RAM và giữ nguyên tính đúng đắn nghiệp vụ.
2. **Phạm vi chức năng:** Tải file mẫu, Import 1 sheet hoặc nhiều sheet (VD: Sheet Đơn hàng + Sheet Hàng hóa đơn hàng liên kết bằng mã ổn định), Mapping cột, Preview & Validate & Kiểm tra trùng, Queue batch processing kèm tiến độ & file tải dòng lỗi; Export theo chọn/bộ lọc/toàn bộ (XLSX/CSV/JSON), tách sheet/file khi vượt giới hạn Excel, chống formula injection.
3. **Nghiệp vụ:** Import chứng từ (Báo giá/Đơn hàng) bắt buộc đi qua cùng `PricingEngine` và Actions nghiệp vụ, không tạo đơn thiếu dòng hàng hoặc dòng mồ côi. Export dữ liệu khách hàng lưu private storage, kiểm tra quyền khi tải xuống. Không chạy macro hay công thức nguy hiểm từ file upload.
4. **Trường dữ liệu:** `import_batches` (`code`, `module`, `mode` [create/update/upsert], `file_path`, `mapping_json`, `total_rows`, `processed_rows`, `success_rows`, `error_rows`, `error_file_path`, `status`, `created_by`), `import_rows` (`batch_id`, `row_index`, `status`, `error_message`), `export_batches` (`code`, `module`, `format`, `filters_json`, `total_rows`, `processed_rows`, `file_path`, `status`, `expires_at`, `created_by`).
5. **Database relationships:** `ImportBatch` hasMany `ImportRow`; `ImportBatch`/`ExportBatch` belongsTo `User`.
6. **Routes:** `/import-export`, `/import-export/import`, `/import-export/export/{batch}/download` *(Kế hoạch Phase 15)*.
7. **Controllers:** `ImportController`, `ExportController`.
8. **Services:** `StreamingExcelReader`, `SpreadsheetSecuritySanitizer`, `ChunkExportWriter`.
9. **Actions:** `StartImportBatchAction`, `CancelBatchAction`, `RequestExportBatchAction`.
10. **Jobs:** `ProcessImportChunkJob`, `ProcessExportChunkJob`.
11. **Events:** `ImportBatchCompleted`, `ExportBatchReady`.
12. **Listeners:** `NotifyUserOnBatchCompletedListener`.
13. **State Machine:** `pending` -> `validating` -> `queued` -> `processing` -> `completed` | `completed_with_errors` | `failed` | `cancelled`.
14. **Frontend components:** Wizard Import 5 bước (Upload -> Chọn Sheet & Map Cột -> Preview & Kiểm tra trùng -> Tiến độ Queue -> Tải file lỗi), Thanh tiến độ Export trong Notification/Drawer.
15. **Validation:** Kiểm tra MIME & cấu trúc file thật; cấm ký tự điều khiển nguy hiểm; escape formula injection (`=`, `+`, `-`, `@`, `\t`, `\r`) khi xuất CSV/XLSX.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** Tất cả các module dữ liệu & `PRICING_ENGINE`, `NOTIFICATION`, `AUDIT`.
18. **Edge cases:** Import file 200.000 dòng có 15 dòng sai định dạng -> 199.985 dòng hợp lệ vẫn xử lý theo chế độ chọn hoặc rollback từng chứng từ cha-con lỗi, xuất file Excel chứa đúng 15 dòng lỗi kèm lý do; người dùng nhấn Hủy batch khi đang chạy chunk.
19. **Test cases:** `TC-IO-01..08`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Phase 2 có import cơ bản; Phase 15 hoàn thiện engine streaming/multi-sheet quy mô lớn).
21. **Các vấn đề đã biết:** Cần xin phê duyệt package streaming Excel hiệu năng cao (ví dụ `openspout/openspout` hoặc `maatwebsite/excel` tùy benchmark) trước khi cài đặt.
