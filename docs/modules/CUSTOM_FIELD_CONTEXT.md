# Context Phân Hệ: Trường Tùy Chỉnh & Bố Cục (`CUSTOM_FIELD_CONTEXT.md`)

1. **Mục tiêu:** Cho phép quản trị viên tùy biến thêm trường dữ liệu, sắp xếp bố cục màn hình, cấu hình cột bảng và ghép trường khi chuyển đổi phân hệ (tham chiếu Thiết lập phân hệ của MISA) mà không sửa code hay chạy DDL phá hủy bảng.
2. **Phạm vi chức năng:** 15 kiểu trường (`text`, `textarea`, `integer`, `decimal`, `currency`, `date`, `datetime`, `checkbox`, `select`, `multi_select`, `email`, `phone`, `url`, `record_ref`, `safe_formula`), nhóm thông tin/section, ẩn hiện/bắt buộc/giá trị mặc định, cấu hình cột danh sách & bộ lọc, mapping khi chuyển đổi Ao cơ hội -> Tiềm năng -> Khách hàng/Cơ hội.
3. **Nghiệp vụ:** Cấm dùng custom field thay thế các trường tài chính lõi (`grand_total`, `tax_amount`, `paid_amount`, tồn kho). Không cho nhập SQL/PHP/script. Vô hiệu hóa trường đang có dữ liệu chỉ ẩn khỏi form nhập mới, không xóa dữ liệu lịch sử đã lưu.
4. **Trường dữ liệu:** `custom_fields` (`module`, `field_key`, `label`, `field_type`, `options_json`, `default_value`, `is_required`, `is_searchable`, `is_filterable`, `is_active`, `sort_order`), `custom_field_values` (`custom_field_id`, `entity_type`, `entity_id`, `value_text`, `value_number`, `value_date`, `value_json`), `module_layouts` (`module`, `layout_name`, `sections_json`, `conversion_mapping_json`).
5. **Database relationships:** `CustomField` hasMany `CustomFieldValue`. Index theo `(custom_field_id, value_number)`, `(custom_field_id, value_date)`, `(entity_type, entity_id)`.
6. **Routes:** `/settings/modules`, `/settings/modules/{module}/fields`, `/settings/modules/{module}/layouts` *(Kế hoạch Phase 14)*.
7. **Controllers:** `ModuleCustomizationController`.
8. **Services:** `CustomFieldValidationService`, `CustomFieldQueryService`.
9. **Actions:** `SaveCustomFieldAction`, `UpdateModuleLayoutAction`, `DeactivateCustomFieldAction`.
10. **Jobs:** Không bắt buộc.
11. **Events:** `CustomFieldUpdated`.
12. **Listeners:** `AuditCustomizationListener`.
13. **State Machine:** `is_active` bật/tắt an toàn.
14. **Frontend components:** Trình kéo thả bố cục Section & Trường dữ liệu, Bảng ghép trường chuyển đổi dữ liệu.
15. **Validation:** `field_key` chuẩn `snake_case`, không trùng cột hệ thống; validate giá trị theo `field_type` khi lưu bản ghi nghiệp vụ.
16. **Công thức:** Công thức an toàn (nếu dùng `safe_formula`) chỉ cho phép toán học `+ - * /` trên các trường số whitelist qua AST parser, không dùng `eval`.
17. **Module phụ thuộc:** Tất cả các module chính & `LEAD_POOL`, `LEAD`, `AUDIT`.
18. **Edge cases:** Đổi kiểu trường từ `text` sang `decimal` khi đã có dữ liệu chữ -> chặn đổi kiểu phá dữ liệu, yêu cầu tạo trường mới hoặc chuyển đổi có kiểm soát.
19. **Test cases:** `TC-CUSTF-01..03`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 14).
21. **Các vấn đề đã biết:** Cần đánh index hợp lý trên `custom_field_values` để lọc nhanh với 100k bản ghi.
