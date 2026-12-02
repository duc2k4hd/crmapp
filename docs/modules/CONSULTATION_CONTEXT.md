# Context Phân Hệ: Thẻ Tư Vấn (`CONSULTATION_CONTEXT.md`)

1. **Mục tiêu:** Ghi nhận và theo dõi quá trình tư vấn chuyên sâu (nhu cầu kỹ thuật, giải pháp, cấu hình, hoặc bố cục Phiếu sửa chữa theo tham chiếu MISA) từ khách hàng/tiềm năng.
2. **Phạm vi chức năng:** Tạo thẻ tư vấn thủ công hoặc sinh từ Thẻ chăm sóc/Hỗ trợ, gắn sản phẩm/serial, lưu nội dung tư vấn & kết quả, chuyển đổi thành Cơ hội hoặc Báo giá.
3. **Nghiệp vụ:** Cho phép liên kết với `care_card_id`, `customer_id`, `contact_id`, `lead_id`, `product_id`; lưu đầy đủ lịch sử tương tác vào Customer 360.
4. **Trường dữ liệu:** `consultation_cards` (`code`, `customer_id`, `contact_id`, `lead_id`, `care_card_id`, `consultation_type`, `subject`, `requirements`, `solution_notes`, `interested_products_json`, `outcome`, `next_follow_up_at`, `owner_id`, `assigned_to`, `status`, `version`).
5. **Database relationships:** `ConsultationCard` belongsTo `Customer`, `Contact`, `Lead`, `CareCard`; morphMany `Activity`, `Attachment`.
6. **Routes:** `/consultation-cards` *(Kế hoạch Phase 11)*.
7. **Controllers:** `ConsultationCardController`.
8. **Services:** `ConsultationEscalationService`.
9. **Actions:** `CreateConsultationCardAction`, `ConvertConsultationToOpportunityAction`.
10. **Jobs:** Không bắt buộc.
11. **Events:** `ConsultationCardCreated`, `ConsultationCardClosed`.
12. **Listeners:** `SyncTimelineListener`.
13. **State Machine:** `new` -> `consulting` -> `proposed` -> `completed` | `cancelled`.
14. **Frontend components:** Shared DataTable Thẻ tư vấn, Detail View tích hợp Tab Tài liệu/Sản phẩm & nút Sinh Cơ hội / Sinh Báo giá.
15. **Validation:** Bắt buộc `subject` và ít nhất 1 đối tượng khách hàng/tiềm năng.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `CUSTOMER_CARE`, `CUSTOMER`, `LEAD`, `PRODUCT`, `OPPORTUNITY`, `QUOTATION`.
18. **Edge cases:** Thẻ tư vấn mở từ Thẻ chăm sóc phải giữ liên kết truy vết 2 chiều.
19. **Test cases:** `CustomerCareTest` (`TC-CARE-05..06`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 11)`.
21. **Các vấn đề đã biết:** Chưa có.
