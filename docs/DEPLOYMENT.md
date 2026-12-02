# Hướng Dẫn Triển Khai & Vận Hành (`DEPLOYMENT.md`)

## 1. Thông Tin Môi Trường Production Mục Tiêu
- **Domain:** `https://crmapp.id.vn`
- **PHP:** `8.4+` (bắt buộc extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `xml`, `zip`, `gd` hoặc `imagick`).
- **Database:** MySQL `8.0+` / `9.1` (InnoDB).
- **Webserver:** Nginx / Apache + PHP-FPM + HTTPS (TLS 1.2/1.3).
- **Process Manager:** Supervisor cho Queue Worker (`php artisan queue:work --tries=3 --backoff=10,60,300`).
- **Cron:** `* * * * * cd /path/to/crmapp && php artisan schedule:run >> /dev/null 2>&1`.

---

## 2. Quy Trình Build & Deploy Chuẩn
1. `composer install --no-dev --optimize-autoloader`
2. `npm ci && npm run build` (xuất assets ra `/public/assets/build/`)
3. Cấu hình `.env` chuẩn production: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://crmapp.id.vn`, `APP_TIMEZONE=UTC` (hiển thị `Asia/Ho_Chi_Minh` ở lớp app settings), `SESSION_SECURE_COOKIE=true`.
4. `php artisan migrate --force` (tuyệt đối không chạy `migrate:fresh` hay `db:wipe` trên production).
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
6. Khởi động lại Queue workers: `php artisan queue:restart`.
7. Kiểm tra `/api/v1/health` (DB, Queue, Storage writable, Scheduler heartbeat).

---

## 3. Chính Sách Storage & Symlink An Toàn
- Không tạo symlink công khai trỏ thẳng vào toàn bộ `storage/app/public/` nếu trong đó có `protected/`.
- Chỉ symlink các thư mục con công khai (`/branding`, `/products`, `/categories`, `/brands`, `/pwa`) hoặc cấu hình disk `public_media` riêng tách biệt hoàn toàn với disk `protected_documents` / `private_exports`.
