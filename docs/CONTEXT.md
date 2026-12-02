# Context Chính Dự Án CRM App (`/docs/CONTEXT.md`)

> Tài liệu nguồn sự thật trung tâm cho toàn bộ dự án **CRM App**. Mọi AI Agent phải đọc tài liệu này cùng `/AGENTS.md` và context module tương ứng trước khi thực hiện bất kỳ thay đổi mã nguồn nào.

---

## 1. Tổng Quan Dự Án
- **Tên ứng dụng:** CRM App — *Quản Lý Khách Hàng & Bán Hàng Toàn Diện | CRM App*
- **Domain dự kiến:** `https://crmapp.id.vn`
- **Mục tiêu:** Quản lý khép kín 30 bước vòng đời khách hàng từ tiếp nhận Ao cơ hội -> Tiềm năng -> Khách hàng/Liên hệ -> Cơ hội -> Báo giá -> Đơn hàng -> Hợp đồng -> Giao hàng/Kho -> Hóa đơn -> Ghi nhận doanh số -> Thực thu/Công nợ -> Trả lại hàng bán -> Bảo hành/CSKH -> Mục tiêu/KPI & Báo cáo quản trị.
- **Tham chiếu nghiệp vụ:** MISA AMIS CRM (đối chiếu minh bạch tại [FEATURE_PARITY_MATRIX.md](research/FEATURE_PARITY_MATRIX.md)).
- **Mô hình người dùng:** Single-tenant, không mở đăng ký công khai. Giai đoạn 1 chỉ Admin vận hành toàn hệ thống nhưng mọi bảng nghiệp vụ bắt buộc có `owner_id`, `created_by`, `updated_by`, `assigned_to`, `department_id`, `approved_by`, `approved_at` để mở rộng đa nhân sự về sau.

---

## 2. Tech Stack Đã Xác Minh Thực Tế
- **PHP:** `8.4.4`
- **Framework:** `laravel/framework` `13.45.0`
- **Database:** MySQL `9.1.0` (`InnoDB`, DB `crmapp`, charset `utf8mb4_unicode_ci`)
- **Frontend:** Laravel Blade + Livewire + Alpine.js + Tailwind CSS v4 (`@tailwindcss/vite: ^4.0.0`) + Vite `8.0.0` + Lucide Icons + Font `Be Vietnam Pro` / `Inter` self-hosted + Chart.js.
- **Testing & Formatting:** PHPUnit `12.5.45`, Laravel Pint `1.32.3`, Laravel Boost `2.11.1`.

---

## 3. Kiến Trúc & Cấu Trúc Source Code
- **Mô hình:** Modular Monolith trên Laravel (`app/Domains/<Module>/` hoặc cấu trúc chuẩn Laravel kết hợp `Services`, `Actions`, `States`, `Policies`, `Events`, `Listeners`, `Jobs`, `Http/Requests`).
- **Quy tắc phân tầng:**
  - Controller chỉ nhận FormRequest, kiểm tra Policy/Authorization, gọi Action/Service và trả Response/View. Không chứa logic nghiệp vụ hay tính tiền phức tạp.
  - Không thực hiện query database trực tiếp trong Blade template.
  - Dùng chung một `PricingEngine` và `PriceResolutionService` cho Báo giá, Đơn hàng, Hóa đơn, Trả hàng.
  - Giao tiếp liên module dùng **Domain Events** kết hợp **Transactional Outbox** (`outbox_messages`) — tuyệt đối không phát side effect (gửi mail, webhook, sync) trước khi DB Transaction commit thành công.
  - Dùng **Row-level Locking** (`lockForUpdate()`) và **Optimistic Concurrency Control** (`version` column) cho sinh mã chứng từ, chuyển đổi Lead, giữ hàng kho, chuyển Báo giá -> Đơn hàng, phân bổ thanh toán.

---

## 4. Quy Tắc Database & Toàn Vẹn Dữ Liệu
- Engine bắt buộc: `InnoDB`.
- Tiền tệ/số lượng/tỷ lệ: `DECIMAL(18,2)`, `DECIMAL(18,4)`, `DECIMAL(8,4)` — **tuyệt đối không dùng `FLOAT`/`DOUBLE`**.
- Mã chứng từ sinh từ bảng `number_sequences` trong transaction có lock (không dùng `MAX(id) + 1`), có unique constraint, không tái sử dụng mã đã phát hành.
- Không `ON DELETE CASCADE` trên chứng từ kinh doanh/tài chính quan trọng (`customers`, `quotations`, `orders`, `invoices`, `payments`, `receivables`, `sales_returns`, ledgers).
- Lưu **Snapshot** thông tin khách hàng, địa chỉ, hàng hóa, đơn giá, thuế suất, chiết khấu trên chứng từ đã xác nhận để master data thay đổi không làm sai lệch lịch sử.
- Timestamp lưu `UTC`, hiển thị chuyển đổi sang `Asia/Ho_Chi_Minh`. Ngày chứng từ dùng `DATE`.

---

## 5. Quy Tắc Nghiệp Vụ, Tính Tiền, Doanh Số & Báo Cáo
- Xem chi tiết tại:
  - [BUSINESS_RULES.md](BUSINESS_RULES.md)
  - [STATE_MACHINES.md](STATE_MACHINES.md)
  - [PRICING_RULES.md](PRICING_RULES.md)
  - [FINANCIAL_RULES.md](FINANCIAL_RULES.md)
  - [SALES_RECOGNITION_RULES.md](SALES_RECOGNITION_RULES.md)
  - [REPORT_FORMULAS.md](REPORT_FORMULAS.md)

---

## 6. Quy Tắc UI/UX, Assets & Lưu Trữ File
- **Design System:** Light Mode mặc định, nền `#FFFFFF`, surface `#F8FAFC`, chữ `#0F172A`, primary `#2563EB`, border `#E2E8F0`. Mật độ cao chuyên nghiệp kiểu Enterprise CRM (giống tham chiếu ảnh giao diện khách hàng & Customer 360), bảng dữ liệu tabular numbers, căn phải cột tiền. Tham chiếu [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md).
- **Assets:** Toàn bộ assets build về `/public/assets/` (`/css`, `/js`, `/fonts`, `/vendor`, `/build`). Font self-hosted.
- **Lưu trữ file:** Ảnh đặt trong `/storage/app/public/` phân tách thư mục công khai và `/protected/`. Không tạo symlink mở tung thư mục `/protected/`. File nhạy cảm (chứng từ, hợp đồng, ảnh chuyển khoản, export) phục vụ qua controller kiểm tra auth & policy; không lưu Base64 ảnh vào DB.

---

## 7. Quy Tắc Bảo Mật, Kiểm Thử & Git
- **Bảo mật:** [SECURITY.md](SECURITY.md) — Private auth, 2FA, CSRF, XSS, SQLi, SSRF guard, CSP, chống spreadsheet formula injection khi Export.
- **Kiểm thử:** [TESTING_PLAN.md](TESTING_PLAN.md) & [TEST_MATRIX.md](TEST_MATRIX.md) — Mục tiêu >= 90% coverage cho Pricing, Sales Recognition, Receivable, State Machines; bắt buộc test E2E kịch bản 8 bước.
- **Git:** Chỉ in commit message tiếng Việt có dấu (Conventional Commits) trong chat. Không tự chạy `git add`, `git commit`, `git push`.

---

## 8. Danh Sách 46 Phân Hệ & Liên Kết Context

1. [AUTH_CONTEXT.md](modules/AUTH_CONTEXT.md)
2. [DASHBOARD_CONTEXT.md](modules/DASHBOARD_CONTEXT.md)
3. [LEAD_POOL_CONTEXT.md](modules/LEAD_POOL_CONTEXT.md)
4. [LEAD_CONTEXT.md](modules/LEAD_CONTEXT.md)
5. [CUSTOMER_CONTEXT.md](modules/CUSTOMER_CONTEXT.md)
6. [CONTACT_CONTEXT.md](modules/CONTACT_CONTEXT.md)
7. [OPPORTUNITY_CONTEXT.md](modules/OPPORTUNITY_CONTEXT.md)
8. [SALES_PIPELINE_CONTEXT.md](modules/SALES_PIPELINE_CONTEXT.md)
9. [ACTIVITY_CONTEXT.md](modules/ACTIVITY_CONTEXT.md)
10. [CUSTOMER_CARE_CONTEXT.md](modules/CUSTOMER_CARE_CONTEXT.md)
11. [PRODUCT_CONTEXT.md](modules/PRODUCT_CONTEXT.md)
12. [PRICE_POLICY_CONTEXT.md](modules/PRICE_POLICY_CONTEXT.md)
13. [PROMOTION_CONTEXT.md](modules/PROMOTION_CONTEXT.md)
14. [QUOTATION_CONTEXT.md](modules/QUOTATION_CONTEXT.md)
15. [ORDER_CONTEXT.md](modules/ORDER_CONTEXT.md)
16. [CONTRACT_CONTEXT.md](modules/CONTRACT_CONTEXT.md)
17. [SALES_RECOGNITION_CONTEXT.md](modules/SALES_RECOGNITION_CONTEXT.md)
18. [INVENTORY_CONTEXT.md](modules/INVENTORY_CONTEXT.md)
19. [DELIVERY_CONTEXT.md](modules/DELIVERY_CONTEXT.md)
20. [PURCHASE_REQUEST_CONTEXT.md](modules/PURCHASE_REQUEST_CONTEXT.md)
21. [INVOICE_CONTEXT.md](modules/INVOICE_CONTEXT.md)
22. [PAYMENT_CONTEXT.md](modules/PAYMENT_CONTEXT.md)
23. [RECEIVABLE_CONTEXT.md](modules/RECEIVABLE_CONTEXT.md)
24. [SALES_RETURN_CONTEXT.md](modules/SALES_RETURN_CONTEXT.md)
25. [CAMPAIGN_CONTEXT.md](modules/CAMPAIGN_CONTEXT.md)
26. [CONSULTATION_CONTEXT.md](modules/CONSULTATION_CONTEXT.md)
27. [SUPPORT_CONTEXT.md](modules/SUPPORT_CONTEXT.md)
28. [WARRANTY_CONTEXT.md](modules/WARRANTY_CONTEXT.md)
29. [SALES_PROJECT_CONTEXT.md](modules/SALES_PROJECT_CONTEXT.md)
30. [DISTRIBUTOR_CONTEXT.md](modules/DISTRIBUTOR_CONTEXT.md)
31. [FIELD_SALES_CONTEXT.md](modules/FIELD_SALES_CONTEXT.md)
32. [CUSTOMER_PORTAL_CONTEXT.md](modules/CUSTOMER_PORTAL_CONTEXT.md)
33. [TARGET_CONTEXT.md](modules/TARGET_CONTEXT.md)
34. [REPORT_CONTEXT.md](modules/REPORT_CONTEXT.md)
35. [WORKFLOW_CONTEXT.md](modules/WORKFLOW_CONTEXT.md)
36. [APPROVAL_CONTEXT.md](modules/APPROVAL_CONTEXT.md)
37. [CUSTOM_FIELD_CONTEXT.md](modules/CUSTOM_FIELD_CONTEXT.md)
38. [DOCUMENT_TEMPLATE_CONTEXT.md](modules/DOCUMENT_TEMPLATE_CONTEXT.md)
39. [IMPORT_EXPORT_CONTEXT.md](modules/IMPORT_EXPORT_CONTEXT.md)
40. [INTEGRATION_CONTEXT.md](modules/INTEGRATION_CONTEXT.md)
41. [NOTIFICATION_CONTEXT.md](modules/NOTIFICATION_CONTEXT.md)
42. [SEARCH_CONTEXT.md](modules/SEARCH_CONTEXT.md)
43. [AUDIT_CONTEXT.md](modules/AUDIT_CONTEXT.md)
44. [SETTINGS_CONTEXT.md](modules/SETTINGS_CONTEXT.md)
45. [PWA_CONTEXT.md](modules/PWA_CONTEXT.md)
46. [BACKUP_CONTEXT.md](modules/BACKUP_CONTEXT.md)

---

## 9. Tiến Độ & Giới Hạn Không Được Vi Phạm
- **Tiến độ hiện tại:** Hoàn tất Phase 0 (Nghiên cứu & Kiến trúc). Chi tiết xem [PROGRESS.md](PROGRESS.md).
- **Giới hạn tuyệt đối:** Không dùng mock API/nút giả; không dùng một cột `status` duy nhất cho Đơn hàng; không trừ tồn kho 2 lần; không cộng trùng doanh số/thực thu/công nợ; không tự động sửa chứng từ đã xác nhận hoặc dữ liệu lịch sử.
