# Context Phân Hệ: Tiềm Năng (`LEAD_CONTEXT.md`)

1. **Mục tiêu:** Quản lý, chăm sóc, chấm điểm và chuyển đổi khách hàng tiềm năng thành Khách hàng, Liên hệ và Cơ hội bán hàng một cách nguyên tử.
2. **Phạm vi chức năng:** CRUD, nhân bản, Import/Export, lọc nâng cao, tag, gọi/email/lịch hẹn/nhiệm vụ/ghi chú, bàn giao, chấm điểm (Lead Scoring), kiểm tra & gộp trùng, chuyển đổi tiềm năng có preview & field mapping, thùng rác.
3. **Nghiệp vụ:** Chuyển đổi thực hiện trong `DB::transaction`, lưu `lead_conversions`, giữ nguyên bản ghi Lead ở trạng thái `converted` (không xóa), chống chuyển đổi lặp, rollback toàn bộ nếu một bước tạo Khách hàng/Liên hệ/Cơ hội thất bại.
4. **Trường dữ liệu:** `leads` (`code`, `salutation`, `full_name`, `job_title`, `company_name`, `entity_type`, `phone`, `normalized_phone`, `secondary_phone`, `email`, `normalized_email`, `website`, `address`, `industry_id`, `company_size`, `need`, `interested_products`, `expected_budget`, `source_id`, `campaign_id`, `referrer_id`, `owner_id`, `rating`, `score`, `status`, `last_care_at`, `next_care_at`, `unqualified_reason`, `converted_at`, `version`); `lead_scores`, `lead_conversions`.
5. **Database relationships:** `Lead` belongsTo `LeadSource`, `Campaign`, `User`; hasOne `LeadConversion`; morphMany `Activity`, `Note`, `Attachment`, `Tag`.
6. **Routes:** `/leads`, `/leads/{id}/convert`, `/leads/merge`, `/leads/import` *(Kế hoạch Phase 2)*.
7. **Controllers:** `LeadController`, `LeadConversionController`, `LeadMergeController`.
8. **Services:** `LeadScoringService`, `DuplicateDetectionService`.
9. **Actions:** `ConvertLeadAction`, `MergeLeadsAction`, `ScoreLeadAction`, `BulkAssignLeadsAction`.
10. **Jobs:** `ImportLeadsJob`, `CheckUnprocessedLeadsJob`.
11. **Events:** `LeadCreated`, `LeadConverted`, `LeadsMerged`.
12. **Listeners:** `SyncLeadActivitiesOnConversionListener`, `NotifyOwnerOnLeadAssignedListener`.
13. **State Machine:** `uncontacted` -> `contacting` -> `contacted` -> `qualified_need` -> `consulting` -> `qualified` -> `converted` | `no_need` | `unqualified`.
14. **Frontend components:** Shared DataTable Tiềm năng, Lead Detail Drawer/Page + Score breakdown badge, Convert Lead Preview Modal (chọn tạo mới hay gắn vào KH/LH có sẵn + mapping trường).
15. **Validation:** Chuẩn hóa SĐT/Email; chặn chuyển đổi nếu `status = converted`; bắt buộc `unqualified_reason` khi chuyển sang `unqualified`.
16. **Công thức:** `score = SUM(điểm các quy tắc thỏa mãn trong LeadScoringService)` có giải thích từng tiêu chí.
17. **Module phụ thuộc:** `LEAD_POOL`, `CUSTOMER`, `CONTACT`, `OPPORTUNITY`, `ACTIVITY`, `CAMPAIGN`, `AUDIT`.
18. **Edge cases:** Chuyển đổi trùng do double-click; khách hàng đã tồn tại trùng MST/SĐT nhưng người dùng muốn tạo liên hệ mới thuộc khách hàng đó.
19. **Test cases:** `TC-LEAD-01..08`, `TC-CONV-01..09`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 2)` — Đã hoàn tất bảng `leads` & `lead_conversions`, `LeadScoringService`, `DuplicateDetectionService`, `ConvertLeadAction` (atomic transaction), `LeadController`, views `crm/leads/*` và kiểm thử qua `LeadPoolAndConversionTest`.
21. **Các vấn đề đã biết:** Đã mở rộng `ConvertLeadAction` tạo đồng thời Cơ hội trong cùng DB transaction tại Phase 3.
