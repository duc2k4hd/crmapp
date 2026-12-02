# Context Phân Hệ: Ao Cơ Hội (`LEAD_POOL_CONTEXT.md`)

1. **Mục tiêu:** Tiếp nhận, sàng lọc, kiểm tra trùng và phân phối đầu mối khách hàng từ mọi kênh trước khi đưa vào quy trình chăm sóc/bán hàng chính thức.
2. **Phạm vi chức năng:** Tiếp nhận thủ công/Webform/API/Excel, kiểm tra trùng, nhận xử lý (claim), phân công, từ chối/hủy có lý do, chuyển sang Tiềm năng/Khách hàng/Liên hệ/Cơ hội, gắn thẻ, thao tác hàng loạt, Import/Export.
3. **Nghiệp vụ:** Chống trùng webhook bằng `idempotency_key`; chống hai người cùng claim một bản ghi bằng `lockForUpdate()`; đồng bộ nội dung trao đổi thành ghi chú bản ghi đích và lưu liên kết truy vết ngược.
4. **Trường dữ liệu:** `lead_pools` (`id`, `code`, `full_name`, `company_name`, `phone`, `normalized_phone`, `email`, `normalized_email`, `need_description`, `interested_products`, `source_id`, `campaign_id`, `received_at`, `assigned_to`, `priority`, `status`, `notes`, `source_payload`, `idempotency_key`, `converted_to_type`, `converted_to_id`, `cancel_reason`, `version`).
5. **Database relationships:** `LeadPool` belongsTo `LeadSource`, `Campaign`, `User` (`assigned_to`); morphMany `Tag`, `Note`, `Activity`.
6. **Routes:** `/lead-pools`, `/lead-pools/{id}/claim`, `/lead-pools/{id}/convert`, `/api/v1/lead-pools/ingest` *(Kế hoạch Phase 2 & 15)*.
7. **Controllers:** `LeadPoolController`, `Api\V1\LeadPoolIngestController`.
8. **Services:** `LeadPoolDuplicateChecker`, `PhoneEmailNormalizer`.
9. **Actions:** `IngestLeadPoolAction`, `ClaimLeadPoolAction`, `ConvertLeadPoolAction`, `CancelLeadPoolAction`.
10. **Jobs:** `ProcessLeadPoolImportJob`.
11. **Events:** `LeadPoolReceived`, `LeadPoolClaimed`, `LeadPoolConverted`.
12. **Listeners:** `TriggerLeadPoolWorkflowListener`.
13. **State Machine:** `new` -> `pending` -> `claimed` -> `processing` -> `converted` | `cancelled` (chi tiết [STATE_MACHINES.md](../STATE_MACHINES.md)).
14. **Frontend components:** Shared DataTable Ao cơ hội, Modal Kiểm tra trùng & Nhận xử lý, Quick Create drawer.
15. **Validation:** Ít nhất một thông tin liên hệ (SĐT hoặc Email) và Họ tên; `idempotency_key` duy nhất trong cửa sổ cấu hình.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `LEAD`, `CUSTOMER`, `CONTACT`, `OPPORTUNITY`, `CAMPAIGN`, `AUDIT`, `WORKFLOW`.
18. **Edge cases:** Webhook retry gửi lại cùng payload; hai nhân viên nhấn Nhận xử lý cùng mili-giây; thiếu trường bắt buộc ở phân hệ đích khi chuyển đổi.
19. **Test cases:** `TC-LP-01..07`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 2)` — Đã hoàn tất bảng `lead_pools`, `LeadPoolController` (Web + `/api/v1/lead-pools/ingest` idempotent), `ClaimLeadPoolAction` (`lockForUpdate()`), view `crm/lead-pools/index` và kiểm thử qua `LeadPoolAndConversionTest`.
21. **Các vấn đề đã biết:** Cần ghép trường linh hoạt khi Admin bật thêm trường bắt buộc ở Tiềm năng/Khách hàng ở Phase 14.
