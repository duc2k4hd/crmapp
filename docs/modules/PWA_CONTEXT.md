# Context Phân Hệ: PWA & Trải Nghiệm Mobile (`PWA_CONTEXT.md`)

1. **Mục tiêu:** Mang lại trải nghiệm sử dụng CRM App mượt mà như ứng dụng native trên Android, iOS, Windows, macOS thông qua Progressive Web App (PWA) và giao diện mobile chuyên biệt.
2. **Phạm vi chức năng:** Web App Manifest (`CRM App`, icons, maskable icons, theme color `#2563EB`, standalone display), Service Worker (cache static assets an toàn + offline fallback page + cơ chế cập nhật phiên bản mới), hướng dẫn Add to Home Screen, Bottom Navigation 5 mục, Quick Create Action Sheet, Bottom Sheets cho Filter/Customer selector, Full-screen Selector/Dialog cho Báo giá & Đơn hàng trên Mobile.
3. **Nghiệp vụ:** Chỉ cache **static assets an toàn** (`/public/assets/*` và trang offline fallback). Tuyệt đối **không** cache tùy tiện dữ liệu nhạy cảm của khách hàng, báo giá, đơn hàng, hợp đồng, công nợ trong Cache Storage; bắt buộc xóa mọi cache tạm khi Logout để không lộ dữ liệu phiên cũ.
4. **Trường dữ liệu:** `user_settings.pwa_push_subscription` (tùy chọn Web Push nếu bật và được cấp quyền), file tĩnh `public/manifest.webmanifest`, `public/sw.js`, icons tại `/storage/app/public/pwa/` hoặc `/public/assets/pwa/`.
5. **Database relationships:** Không phát sinh bảng nghiệp vụ phức tạp trừ bảng subscription nếu bật Web Push.
6. **Routes:** `/offline`, `/manifest.webmanifest` *(Kế hoạch Phase 17)*.
7. **Controllers:** `PwaController`.
8. **Services:** `MobileShellService`.
9. **Actions:** `RegisterPushSubscriptionAction`.
10. **Jobs:** Không bắt buộc.
11. **Events:** Không.
12. **Listeners:** Không.
13. **State Machine:** Không áp dụng.
14. **Frontend components:** Mobile Bottom Nav, Sticky Action Bar (tôn trọng `env(safe-area-inset-bottom)` và virtual keyboard), Mobile List Cards thay thế bảng 20 cột, Full-screen Quotation/Order Builder.
15. **Validation:** Kiểm tra CSRF & Auth cho mọi API gọi từ PWA; không hiển thị nút giả offline CRUD nếu chưa có cơ chế đồng bộ & conflict resolution.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `AUTH`, `CUSTOMER`, `QUOTATION`, `ORDER`, `ACTIVITY`, `FIELD_SALES`, `NOTIFICATION`.
18. **Edge cases:** Kiểm thử responsive chuẩn 0px horizontal overflow tại `320px`, `360px`, `375px`, `390px`, `414px`, `768px`, `1024px`, `1280px`, `1440px`, `1920px`; mở bàn phím ảo trên iOS Safari không che mất nút Lưu báo giá.
19. **Test cases:** `TC-UI-*` (Browser tests mobile & desktop).
20. **Trạng thái phát triển:** `Chưa triển khai` (Responsive cơ bản áp dụng từ Phase 1; PWA & Mobile App Shell hoàn chỉnh ở Phase 17).
21. **Các vấn đề đã biết:** Yêu cầu HTTPS (`https://crmapp.id.vn`) để cài đặt PWA và đăng ký Service Worker trên trình duyệt thực tế.
