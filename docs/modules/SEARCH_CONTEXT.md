# Context Phân Hệ: Tìm Kiếm Toàn Hệ Thống (`SEARCH_CONTEXT.md`)

1. **Mục tiêu:** Cho phép tìm kiếm tức thời trên toàn bộ CRM App bằng phím tắt `Ctrl+K` / `Cmd+K` (Command Palette) với độ trễ thấp, hỗ trợ tiếng Việt có dấu và không dấu.
2. **Phạm vi chức năng:** Tìm kiếm theo Mã/Tên/MST/SĐT/Email Khách hàng, Liên hệ, Tiềm năng, Cơ hội, Mã Báo giá, Mã Đơn hàng, Số PO, Mã Hợp đồng, Mã Hóa đơn, Mã/SKU/Model/Serial Hàng hóa, Mã vận đơn, Mã phiếu thu, Ticket; Lịch sử tìm kiếm gần đây; Điều hướng bàn phím (lên/xuống/Enter).
3. **Nghiệp vụ:** Không tải dữ liệu về frontend. Truy vấn server-side qua database index (và cột chuẩn hóa không dấu `search_normalized` hoặc Full-Text Index trên MySQL 9) trả tối đa 5–8 kết quả nổi bật mỗi nhóm phân hệ; highlight từ khóa tìm kiếm đã escape XSS.
4. **Trường dữ liệu:** Tận dụng cột chuẩn hóa (`normalized_phone`, `normalized_email`, `search_text_ascii`) được index trên từng bảng mục tiêu; bảng/user_setting lưu `recent_searches` của người dùng.
5. **Database relationships:** Truy vấn đa bảng giới hạn theo Policy quyền xem của người dùng hiện tại.
6. **Routes:** `/api/v1/search` (hoặc `/search/global`) *(Kế hoạch Phase 1 & mở rộng theo từng Phase)*.
7. **Controllers:** `GlobalSearchController`.
8. **Services:** `GlobalSearchService`, `VietnameseTextNormalizer`.
9. **Actions:** `ExecuteGlobalSearchAction`.
10. **Jobs:** Không bắt buộc (hoặc cập nhật `search_text_ascii` khi save model qua Observer).
11. **Events:** Không.
12. **Listeners:** Không.
13. **State Machine:** Không áp dụng.
14. **Frontend components:** Command Palette Modal (`Ctrl+K` / `Cmd+K`) trong Topbar Shell, Debounce 250ms, phân nhóm kết quả theo phân hệ, keyboard navigation.
15. **Validation:** Độ dài từ khóa tối thiểu 2 ký tự (trừ tìm chính xác mã ngắn), sanitize ký tự wildcard `%` `_` trong `LIKE` query.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** Tất cả các phân hệ có dữ liệu tìm kiếm.
18. **Edge cases:** Gõ "cong ty an phat" (không dấu) tìm được "Công Ty TNHH An Phát"; gõ `0901 234 567` tìm được `0901234567`; query chạy trên 100k bản ghi/bảng phải tối ưu index (ưu tiên prefix match / fulltext thay vì `%keyword%` quét toàn bảng khi có thể).
19. **Test cases:** `TC-UI-*` và kiểm thử hiệu năng tìm kiếm Phase 18.
20. **Trạng thái phát triển:** `Đang triển khai (Phase 1 + Phase 2)` — Đã hoàn tất `GlobalSearchService`, `GlobalSearchController` (`/api/v1/search`), Command Palette `Ctrl+K` trên Shell, tìm kiếm tiếng Việt không dấu cho Khách hàng, Liên hệ, Tiềm năng, Ao cơ hội, Nhân sự, Phòng ban, Audit log, Lối tắt phân hệ; kiểm thử qua `AuditAndSearchAndProtectedFileTest` và `CustomerAndContactAndMergeTest`. Sẽ gắn thêm Cơ hội, Báo giá, Đơn hàng ở các Phase 3–6.
21. **Các vấn đề đã biết:** Cần theo dõi tốc độ query thực tế khi đạt 100k dòng để cân nhắc Full-Text parser hoặc search engine ngoài nếu benchmark chứng minh cần thiết.
