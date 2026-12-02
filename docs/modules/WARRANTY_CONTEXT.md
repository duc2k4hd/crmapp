# Context Phân Hệ: Bảo Hành (`WARRANTY_CONTEXT.md`)

1. **Mục tiêu:** Quản lý phiếu bảo hành theo đơn hàng/phiếu giao/serial và toàn bộ vòng đời tiếp nhận, kiểm tra, sửa chữa, đổi mới hoặc từ chối bảo hành.
2. **Phạm vi chức năng:** Lập phiếu bảo hành từ Đơn hàng hoặc Phiếu giao hàng, quản lý thời hạn bảo hành theo chính sách sản phẩm (ngày giao/ngày kích hoạt), tiếp nhận yêu cầu bảo hành (`warranty_claims`), gửi NCC, sửa chữa, đổi serial mới, từ chối có lý do, in phiếu, tra cứu trên Portal.
3. **Nghiệp vụ:** Không mặc định ngày bắt đầu bảo hành luôn là ngày tạo đơn (cho phép cấu hình theo ngày giao `delivery.delivered_at` hoặc ngày kích hoạt `activated_at`). Đổi sản phẩm có serial bắt buộc lưu ánh xạ `old_serial -> new_serial`. Không tự động gia hạn thời hạn bảo hành sau sửa chữa trừ khi chính sách quy định rõ.
4. **Trường dữ liệu:** `warranties` (`code`, `customer_id`, `order_id`, `order_line_id`, `delivery_id`, `product_id`, `serial_number`, `purchase_date`, `delivery_date`, `activated_at`, `warranty_months`, `expires_at`, `policy_notes`, `status`, `version`), `warranty_claims` (`code`, `warranty_id`, `ticket_id`, `received_at`, `issue_description`, `inspection_result`, `handling_action` [repair/replace/send_supplier/reject], `supplier_id`, `replacement_serial_number`, `rejection_reason`, `completed_at`, `status`).
5. **Database relationships:** `Warranty` belongsTo `Customer`, `Order`, `Delivery`, `Product`; hasMany `WarrantyClaim`.
6. **Routes:** `/warranties`, `/warranties/{id}/claims`, `/warranties/{id}/print` *(Kế hoạch Phase 11)*.
7. **Controllers:** `WarrantyController`, `WarrantyClaimController`.
8. **Services:** `WarrantyEligibilityService`.
9. **Actions:** `IssueWarrantyFromDeliveryAction`, `CreateWarrantyClaimAction`, `ReplaceWarrantySerialAction`.
10. **Jobs:** `CheckWarrantyExpirationJob`.
11. **Events:** `WarrantyActivated`, `WarrantyClaimCompleted`, `WarrantyExpiringSoon`.
12. **Listeners:** `CreateCareCardBeforeWarrantyExpiresListener`.
13. **State Machine:** `warranties.status`: `pending_activation` -> `active` -> `expired` | `voided`. `warranty_claims.status`: `received` -> `inspecting` -> `repairing` | `at_supplier` | `replacing` -> `ready_for_return` -> `completed` | `rejected`.
14. **Frontend components:** Danh sách Bảo hành tra cứu nhanh theo Serial/Mã đơn/Khách hàng, Timeline sửa chữa chi tiết.
15. **Validation:** Kiểm tra `serial_number` hợp lệ và thuộc đơn hàng giao; bắt buộc `rejection_reason` nếu từ chối bảo hành.
16. **Công thức:** `expires_at = start_date.addMonths(warranty_months)`.
17. **Module phụ thuộc:** `CUSTOMER`, `ORDER`, `DELIVERY`, `PRODUCT`, `SUPPORT`, `SUPPLIER`, `DOCUMENT_TEMPLATE`, `CUSTOMER_PORTAL`.
18. **Edge cases:** Một dòng đơn hàng giao 5 thiết bị có 5 serial khác nhau sinh 5 phiếu bảo hành tách biệt theo từng serial.
19. **Test cases:** `CustomerCareTest` (`TC-CARE-09..10`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 11)`.
21. **Các vấn đề đã biết:** Chưa có.
