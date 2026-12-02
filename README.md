# Quản Lý Khách Hàng & Bán Hàng Toàn Diện | CRM App

Hệ thống CRM và Quản lý Bán hàng doanh nghiệp xây dựng trên nền tảng **Laravel 13**, **PHP 8.4**, **MySQL 9**, lấy **MISA AMIS CRM** làm tiêu chuẩn tham chiếu về phạm vi chức năng, quy trình nghiệp vụ, liên kết dữ liệu và trải nghiệm quản lý.

---

## 1. Thông Tin Chính Thức

- **Tên ứng dụng:** CRM App
- **Tên website:** Quản Lý Khách Hàng & Bán Hàng Toàn Diện | CRM App
- **Domain dự kiến:** `https://crmapp.id.vn`
- **Ngôn ngữ:** Tiếng Việt (`vi`)
- **Múi giờ nghiệp vụ:** `Asia/Ho_Chi_Minh` (DB timestamp lưu UTC, ngày nghiệp vụ dùng `DATE`)
- **Tiền tệ mặc định:** VND (định dạng hiển thị `1.000.000 ₫`)
- **Định dạng ngày / giờ:** `dd/MM/yyyy` | `HH:mm` | `dd/MM/yyyy HH:mm` (ngày đầu tuần: Thứ Hai)
- **Giao diện mặc định:** Light Mode (Enterprise density cao, responsive Desktop/Tablet/Mobile & PWA)
- **Kiến trúc:** Modular Monolith trên Laravel (Single-tenant, Private Auth, sẵn sàng mở rộng đa nhân sự)

---

## 2. Công Nghệ Cốt Lõi

- **Backend:** PHP 8.4.4, Laravel Framework 13.45.0, MySQL 9.1.0 (InnoDB), Queue (`database`), Scheduler
- **Frontend:** Laravel Blade + Livewire + Alpine.js + Tailwind CSS v4 + Vite 8 (build output về `/public/assets/`)
- **Testing & Chất lượng:** PHPUnit 12.5, Laravel Pint 1.32, Browser Testing (Playwright/Dusk)

---

## 3. Cấu Trúc Hệ Thống Tài Liệu Bắt Buộc

Mọi lập trình viên và AI Agent phải đọc tài liệu trước khi viết code:

- `/AGENTS.md` — Quy tắc vận hành bắt buộc cho Agent.
- `/docs/CONTEXT.md` — Bối cảnh tổng thể dự án, kiến trúc và quy ước.
- `/docs/research/` — Tài liệu nghiên cứu MISA AMIS CRM và ma trận đối chiếu (`FEATURE_PARITY_MATRIX.md`).
- `/docs/modules/` — 46 tài liệu context chi tiết cho từng phân hệ nghiệp vụ.
- `/docs/DEVELOPMENT_PLAN.md` & `/docs/PROGRESS.md` — Kế hoạch 19 Phase và tiến độ thực tế.

---

## 4. Trạng Thái Hiện Tại

- **Phase hiện tại:** Phase 0 — Research And Architecture (Hoàn tất phân tích và hệ thống tài liệu nền tảng).
- **Phase tiếp theo:** Phase 1 — Foundation (Laravel Foundation, Auth, Application Shell, Shared Data Table, Assets, Settings, Audit).
