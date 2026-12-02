# Context Phân Hệ: Mẫu In & Trộn Tài Liệu (`DOCUMENT_TEMPLATE_CONTEXT.md`)

1. **Mục tiêu:** Quản lý các mẫu in PDF/Word/Email chuyên nghiệp cho Báo giá, Đơn hàng, Hợp đồng, Phiếu giao, Biên bản đối chiếu công nợ, Bảo hành, Trả hàng, Phiếu thu với tiếng Việt chuẩn và bảo toàn snapshot chứng từ.
2. **Phạm vi chức năng:** Tùy chỉnh logo, thông tin doanh nghiệp, header/footer, cột bảng hàng hóa, điều khoản, chữ ký, khổ giấy (A4/A5), font, màu thương hiệu, placeholder có whitelist, xuất PDF nhiều trang lặp tiêu đề bảng.
3. **Nghiệp vụ:** Dùng whitelist placeholder an toàn (không cho thực thi Blade/PHP tùy ý trong mẫu in do người dùng sửa). Sửa mẫu in **không** được làm thay đổi số liệu hoặc file PDF lịch sử đã phát hành/gửi khách (lưu bản PDF đã phát hành vào storage khi gửi).
4. **Trường dữ liệu:** `document_templates` (`code`, `module`, `name`, `paper_size`, `orientation`, `header_html`, `body_html`, `footer_html`, `table_columns_json`, `styles_json`, `is_default`, `is_active`, `version`).
5. **Database relationships:** `DocumentTemplate` thuộc hệ thống cấu hình; các bản PDF đã gửi lưu qua `Attachment` liên kết `Quotation`/`Order`/`Contract`.
6. **Routes:** `/document-templates`, `/document-templates/{id}/preview`, `/document-templates/{id}/reset` *(Kế hoạch Phase 5 & 14)*.
7. **Controllers:** `DocumentTemplateController`.
8. **Services:** `TemplateMergeService`, `PdfRendererService`.
9. **Actions:** `RenderDocumentPdfAction`, `ArchiveIssuedDocumentPdfAction`.
10. **Jobs:** Không bắt buộc (hoặc async khi xuất hàng loạt).
11. **Events:** `DocumentTemplateUpdated`.
12. **Listeners:** `AuditTemplateListener`.
13. **State Machine:** `is_active` / `is_default` theo từng `module`.
14. **Frontend components:** Trình chỉnh sửa mẫu trực quan kèm danh sách biến trộn click-to-copy và màn hình Live Preview PDF.
15. **Validation:** Sanitize HTML template chống XSS/SSRF trong thẻ ảnh; whitelist tuyệt đối mọi placeholder `{{...}}`.
16. **Công thức:** Định dạng số tiền `1.000.000 ₫`, ngày `dd/MM/yyyy` nhất quán từ `AppFormatter`.
17. **Module phụ thuộc:** `QUOTATION`, `ORDER`, `CONTRACT`, `DELIVERY`, `RECEIVABLE`, `WARRANTY`, `SALES_RETURN`, `PAYMENT`, `SETTINGS`.
18. **Edge cases:** Báo giá 120 dòng hàng -> ngắt trang bảng mượt, lặp `<thead>` ở đầu mỗi trang mới, không cắt đôi một dòng hàng giữa 2 trang.
19. **Test cases:** `TC-CUSTF-04..06`, `TC-QUOTE-12`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Mẫu PDF Báo giá cốt lõi ở Phase 5; Trình quản lý mẫu đa phân hệ ở Phase 14).
21. **Các vấn đề đã biết:** Cần xin phê duyệt cài package render PDF hỗ trợ tốt CSS Paged Media & font tiếng Việt ở Phase 5.
