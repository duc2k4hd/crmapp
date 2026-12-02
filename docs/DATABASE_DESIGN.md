# Thiết Kế Cơ Sở Dữ Liệu (Database Design)

- **Hệ quản trị:** MySQL 9.1.0 (`InnoDB`), `utf8mb4_unicode_ci`.
- **Nguyên tắc cốt lõi:**
  1. Mọi bảng nghiệp vụ chính đều có: `id` (BIGINT UNSIGNED AI), `code` (UNIQUE nullable/required tùy bảng), `owner_id`, `created_by`, `updated_by`, `assigned_to`, `department_id`, `approved_by`, `approved_at`, `source_type`, `source_id`, `version` (INT UNSIGNED DEFAULT 1), `created_at`, `updated_at`, `deleted_at` (chỉ soft-delete danh mục, không xóa chứng từ đã ghi sổ).
  2. **Kiểu dữ liệu tài chính & số lượng:**
     - Tiền tệ (`amount`, `unit_price`, `discount_amount`, `tax_amount`, `total_amount`, `balance`): `DECIMAL(18, 2)` (hoặc `DECIMAL(18, 4)` cho đơn giá chi tiết khi cần).
     - Số lượng (`quantity`, `converted_quantity`): `DECIMAL(15, 4)`.
     - Tỷ lệ / Thuế suất (`rate`, `tax_rate`, `discount_rate`, `win_probability`): `DECIMAL(8, 4)`.
     - Tỷ giá (`exchange_rate`): `DECIMAL(18, 6)`.
  3. **Toàn vẹn tham chiếu:** Cấm `ON DELETE CASCADE` trên `customers`, `contacts`, `opportunities`, `quotations`, `orders`, `contracts`, `invoices`, `payments`, `receivables`, `sales_returns`, `stock_movements`, `sales_recognition_entries`. Dùng `RESTRICT` hoặc `NO ACTION`.
  4. **Indexing cho quy mô 100k–1M dòng:**
     - Composite indexes bắt buộc: `(owner_id, status, created_at)`, `(customer_id, order_date)`, `(order_status, sales_status, payment_status)`, `(normalized_phone)`, `(normalized_email)`, `(tax_code)`, `(due_date, status)` trên `receivables`.
     - Bảng `number_sequences`: `(scope_key, period_key)` UNIQUE, khóa dòng bằng `lockForUpdate()` khi cấp số.
  5. **Thời gian:** Mọi cột `TIMESTAMP`/`DATETIME` lưu UTC; các cột ngày nghiệp vụ (`quotation_date`, `order_date`, `due_date`, `recognition_date`, `payment_date`) dùng kiểu `DATE` theo nghiệp vụ Việt Nam.
