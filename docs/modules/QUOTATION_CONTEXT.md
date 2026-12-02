# Context Phân Hệ: Báo Giá (`QUOTATION_CONTEXT.md`)

1. **Mục tiêu:** Cung cấp công cụ lập báo giá chuyên nghiệp, tốc độ cao, tính toán chính xác tuyệt đối, quản lý phiên bản (revision), phê duyệt, xuất PDF tiếng Việt và chuyển đổi toàn phần/từng phần sang Đơn hàng.
2. **Phạm vi chức năng:** Tạo từ Khách hàng/Cơ hội, bảng hàng hóa hỗ trợ tìm server-side/paste Excel/import/nhân bản/kéo thả sắp xếp/ghim-resize-ẩn cột/chiết khấu hàng loạt, revision versioning & so sánh 2 phiên bản, phê duyệt, PDF/Excel/Email/Link bảo mật `/q/{token}`, chuyển sang nhiều Đơn hàng.
3. **Nghiệp vụ:** Không tự gộp 2 dòng hàng khác giá/thuế/ĐVT/thời gian giao. Sửa báo giá đã gửi/duyệt tạo revision mới. Chuyển đổi sang Đơn hàng ghi `quotation_order_allocations` và khóa dòng chống vượt số lượng báo giá hoặc double-click.
4. **Trường dữ liệu:** `quotations` (`code`, `current_revision_id`, `title`, `customer_id`, `contact_id`, `opportunity_id`, `sales_project_id`, `owner_id`, `quotation_date`, `valid_until`, `currency_code`, `exchange_rate`, `price_policy_id`, `billing_address_snapshot`, `shipping_address_snapshot`, `payment_terms`, `delivery_terms`, `warranty_terms`, `internal_note`, `customer_note`, `lifecycle_status`, `approval_status`, `calculation_version`, `subtotal`, `discount_total`, `pre_tax_total`, `tax_total`, `shipping_fee`, `grand_total`, `share_token_hash`, `share_expires_at`, `version`), `quotation_revisions`, `quotation_lines`.
5. **Database relationships:** `Quotation` belongsTo `Customer`, `Contact`, `Opportunity`, `User`; hasMany `QuotationRevision`, `QuotationOrderAllocation`; belongsToMany `Order`.
6. **Routes:** `/quotations`, `/quotations/create`, `/quotations/{quotation}`, `/quotations/{quotation}/edit`, `/quotations/{quotation}/submit-approval`, `/quotations/{quotation}/approve`, `/quotations/{quotation}/reject-approval`, `/quotations/{quotation}/send`, `/quotations/{quotation}/accept`, `/quotations/{quotation}/reject-customer`, `/quotations/{quotation}/share-link`, `/quotations/{quotation}/print`, `/q/{token}` *(Đã triển khai Phase 5; chuyển đổi sang Đơn hàng tiếp nối ở Phase 6)*.
7. **Controllers:** `QuotationController`, `PublicQuotationShareController` *(và `QuotationConversionController` ở Phase 6)*.
8. **Services:** `PricingEngine`, `QuotationLifecycleService`, `QuotationRevisionDiffService`.
9. **Actions:** `SaveQuotationAction` *(và `ConvertQuotationToOrderAction` ở Phase 6)*.
10. **Jobs:** `CheckQuotationExpirationJob`, `SendQuotationEmailJob`.
11. **Events:** `QuotationCreated`, `QuotationRevised`, `QuotationSent`, `QuotationAccepted`, `QuotationConvertedToOrder`.
12. **Listeners:** `TriggerQuotationWorkflowListener`, `LogQuotationAuditListener`.
13. **State Machine:** `lifecycle_status` (`draft`, `sent`, `negotiating`, `accepted`, `rejected_by_customer`, `expired`, `cancelled`) + `approval_status` (chi tiết [STATE_MACHINES.md](../STATE_MACHINES.md)).
14. **Frontend components:** Desktop Spreadsheet-like Quotation Builder (Livewire + Alpine), Revision Comparison Diff Modal, Mobile Full-screen Quotation Dialog & Product Selector.
15. **Validation:** `valid_until >= quotation_date`; ít nhất 1 dòng hàng hợp lệ; server tính lại toàn bộ tiền theo `PricingEngine`; kiểm tra `converted_qty + new_qty <= line.quantity` khi sinh đơn.
16. **Công thức:** Xem [PRICING_RULES.md](../PRICING_RULES.md).
17. **Module phụ thuộc:** `CUSTOMER`, `CONTACT`, `OPPORTUNITY`, `PRODUCT`, `PRICE_POLICY`, `PROMOTION`, `APPROVAL`, `ORDER`, `DOCUMENT_TEMPLATE`.
18. **Edge cases:** Chuyển 100 SP thành 2 đơn (60 + 40), đơn 1 hủy phần 10 SP; gửi lại báo giá đã sửa phải tạo revision mới không sửa đè PDF cũ khách đã nhận.
19. **Test cases:** `QuotationTest` (`TC-QUOTE-01..10`; phần chuyển đổi sang Đơn hàng bổ sung ở Phase 6).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 5)` — phần chuyển đổi toàn phần/từng phần sang Đơn hàng (`quotation_order_allocations`) triển khai cùng Phase 6.
21. **Các vấn đề đã biết:** Bản in A4 tiếng Việt đã dùng `@media print` lặp `<thead>` với font `Be Vietnam Pro` self-hosted; xuất PDF server-side tự động đính kèm email sẽ hoàn thiện cùng hệ thống mẫu in/email ở Phase 14.
