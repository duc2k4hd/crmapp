# Chính Sách Bảo Mật Hệ Thống (`SECURITY.md`)

## 1. Xác Thực & Kiểm Soát Truy Cập
- **Private-by-default:** Mọi trang CRM bắt buộc đăng nhập. Tắt đăng ký công khai (`register` route không tồn tại).
- **Xác thực hai lớp (2FA):** Hỗ trợ TOTP + recovery codes cho Admin.
- **Session & Cookie:** `HttpOnly`, `SameSite=Lax` (hoặc `Strict` cho thao tác nhạy cảm), `Secure=true` trên HTTPS, quản lý thiết bị đăng nhập và đăng xuất các phiên khác.
- **Authorization:** Mọi controller và Livewire action phải qua Policy/Gate (chuẩn bị sẵn scope theo `owner_id` / `department_id` / `role`).
- **Tách xác thực Cổng Khách Hàng:** Guard riêng `portal`, không dùng chung session với Admin.

## 2. Phòng Chống Lỗ Hổng Phổ Biến
- **SQL Injection:** 100% Eloquent / Query Builder parameterized binding. Kiểm duyệt nghiêm ngặt mọi `orderBy`/`selectRaw` từ bộ lọc động bằng whitelist tên cột.
- **XSS:** Blade auto-escape `{{ }}`. Tuyệt đối không dùng `{!! !!}` cho dữ liệu người dùng; mẫu in/email HTML phải qua sanitizer và whitelist placeholder.
- **CSRF & Open Redirect:** Bật CSRF cho toàn bộ form/Livewire; validate URL redirect chỉ cho phép nội bộ.
- **Mass Assignment:** Dùng `$fillable` tường minh trên toàn bộ Models và validate qua `FormRequest`.
- **SSRF:** Kiểm tra DNS/IP trước khi gửi webhook đi (chặn loopback, private network, link-local metadata IP).
- **Spreadsheet Formula Injection:** Khi Export CSV/XLSX, escape các ô bắt đầu bằng `=`, `+`, `-`, `@`, `\t`, `\r` bằng prefix `'`.

## 3. Bảo Vệ File & Dữ Liệu Nhạy Cảm
- File khách hàng, hợp đồng, chứng từ thanh toán, file export lưu ngoài `public/`, phục vụ qua `/files/protected/{id}` sau khi kiểm tra Policy và chống path traversal.
- Security Headers: `Content-Security-Policy`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Robots-Tag: noindex, nofollow` cho toàn bộ khu vực CRM.
- **Audit Log & Secrets:** Không ghi mật khẩu, token, OTP, API secret vào `audit_logs` hay `laravel.log`. Không đưa secret xuống frontend JS/Blade.
- Trên môi trường production: bắt buộc `APP_DEBUG=false`, HTTPS, rate limiting cho đăng nhập và API.
