# Context Phân Hệ: Quy Trình Phê Duyệt (`APPROVAL_CONTEXT.md`)

1. **Mục tiêu:** Kiểm soát rủi ro tài chính và kỷ luật bán hàng thông qua quy trình phê duyệt cấu hình linh hoạt cho Báo giá, Đơn hàng, Chiết khấu vượt mức, Giá dưới giá sàn, Vượt hạn mức nợ, Hủy doanh số, Trả hàng, Yêu cầu mua hàng, Hoàn tiền.
2. **Phạm vi chức năng:** Cấu hình nhiều quy trình phê duyệt theo phân hệ & điều kiện, nhiều cấp duyệt (`approval_steps` bất kỳ ai hoặc tất cả), thời hạn xử lý, khóa các trường trọng yếu khi đang chờ duyệt, lưu snapshot tại thời điểm trình duyệt, phê duyệt/từ chối/thu hồi kèm nhận xét, tự động yêu cầu duyệt lại nếu sửa nội dung quan trọng.
3. **Nghiệp vụ:** Giai đoạn 1 chỉ có Admin hỗ trợ cấu hình duyệt đơn giản hoặc Admin tự duyệt có ghi nhận rõ người thực hiện (tuyệt đối không giả lập chữ ký của nhân sự khác). Không dùng kết quả phê duyệt của phiên bản cũ để hợp thức hóa giá trị đã sửa sau duyệt.
4. **Trường dữ liệu:** `approval_processes` (`code`, `name`, `module`, `conditions_json`, `priority`, `is_active`), `approval_steps` (`process_id`, `step_order`, `approver_mode` [any/all], `approver_users_json`, `approver_roles_json`, `sla_hours`), `approval_requests` (`process_id`, `entity_type`, `entity_id`, `snapshot_hash`, `snapshot_payload_json`, `current_step`, `submitted_by`, `submitted_at`, `status`), `approval_decisions` (`request_id`, `step_order`, `decided_by`, `decision` [approved/rejected], `comment`, `decided_at`).
5. **Database relationships:** `ApprovalProcess` hasMany `ApprovalStep`, `ApprovalRequest`; `ApprovalRequest` hasMany `ApprovalDecision`, morphTo `entity`.
6. **Routes:** `/approvals`, `/approvals/{id}/approve`, `/approvals/{id}/reject`, `/settings/approval-processes` *(Kế hoạch Phase 5/14)*.
7. **Controllers:** `ApprovalQueueController`, `ApprovalProcessController`.
8. **Services:** `ApprovalRuleMatcher`, `ApprovalSnapshotService`.
9. **Actions:** `SubmitForApprovalAction`, `ApproveRequestAction`, `RejectRequestAction`, `WithdrawApprovalAction`.
10. **Jobs:** `CheckOverdueApprovalsJob`.
11. **Events:** `ApprovalSubmitted`, `ApprovalCompleted`, `ApprovalRejected`.
12. **Listeners:** `SyncEntityApprovalStatusListener`, `NotifyApproverListener`.
13. **State Machine:** `approval_requests.status`: `pending` -> `approved` | `rejected` | `withdrawn` | `superseded` (khi sửa chứng từ phải duyệt lại).
14. **Frontend components:** Hộp thư Chờ phê duyệt (Inbox Duyệt), Banner trạng thái & Lịch sử các cấp duyệt trên chi tiết Báo giá/Đơn hàng/Trả hàng.
15. **Validation:** Kiểm tra `snapshot_hash` khớp với dữ liệu hiện tại của chứng từ trước khi ghi nhận quyết định duyệt; khóa sửa dòng hàng/giá khi `pending`.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `QUOTATION`, `ORDER`, `SALES_RECOGNITION`, `SALES_RETURN`, `PURCHASE_REQUEST`, `PAYMENT`, `NOTIFICATION`, `AUDIT`.
18. **Edge cases:** Sửa chiết khấu Báo giá sau khi đã `approved` -> tự động đánh dấu `superseded` và yêu cầu gửi duyệt lại; 2 người duyệt cùng nhấn Duyệt ở bước "bất kỳ ai" cùng một lúc -> dùng `lockForUpdate()`.
19. **Test cases:** `TC-AUTO-07..10`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Phê duyệt cơ bản vào ở Phase 5; Approval Engine đa cấp đầy đủ ở Phase 14).
21. **Các vấn đề đã biết:** Chưa có.
