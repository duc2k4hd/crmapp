# Context Phân Hệ: Quy Trình Làm Việc Tự Động (`WORKFLOW_CONTEXT.md`)

1. **Mục tiêu:** Cung cấp Workflow Engine cấu hình được cho phép tự động hóa công việc chăm sóc, nhắc nhở, cập nhật trường an toàn và tích hợp webhook sau khi sự kiện nghiệp vụ xảy ra.
2. **Phạm vi chức năng:** Trigger (tạo/sửa/đổi trạng thái/đến hạn/quá hạn/sự kiện nghiệp vụ), Điều kiện (AND/OR với toán tử so sánh chuẩn), Hành động (tạo nhiệm vụ, lịch hẹn, email, thông báo, cập nhật trường cho phép, gắn tag, đổi người phụ trách, yêu cầu duyệt, tạo bản ghi liên quan, gọi webhook), Version hóa, Dry-run/Preview, Execution logs, Tạm dừng.
3. **Nghiệp vụ:** Cấm tuyệt đối nhập PHP/JS/`eval`. Không cho phép workflow sửa trực tiếp bảng Ledger hay bỏ qua State Machine. Phát hiện và chặn vòng lặp vô hạn (max execution depth + loop guard). Mọi hành động bất đồng bộ (email, webhook) chỉ thực hiện sau khi transaction nguồn đã commit (qua `outbox_messages`).
4. **Trường dữ liệu:** `workflows` (`code`, `name`, `module`, `trigger_type`, `active_version_id`, `is_active`, `max_runs_per_record`), `workflow_versions` (`workflow_id`, `version_no`, `trigger_config_json`, `published_at`), `workflow_conditions`, `workflow_actions`, `workflow_executions` (`workflow_version_id`, `entity_type`, `entity_id`, `idempotency_key`, `depth`, `status`, `error_message`, `executed_at`).
5. **Database relationships:** `Workflow` hasMany `WorkflowVersion`; `WorkflowVersion` hasMany `WorkflowCondition`, `WorkflowAction`, `WorkflowExecution`.
6. **Routes:** `/workflows`, `/workflows/{id}/dry-run`, `/workflows/{id}/logs` *(Kế hoạch Phase 14)*.
7. **Controllers:** `WorkflowController`.
8. **Services:** `WorkflowConditionEvaluator`, `WorkflowLoopGuardService`, `WorkflowDryRunService`.
9. **Actions:** `ExecuteWorkflowAction`, `PublishWorkflowVersionAction`.
10. **Jobs:** `ProcessOutboxWorkflowsJob`, `RunScheduledWorkflowsJob`.
11. **Events:** `WorkflowExecuted`, `WorkflowFailed`.
12. **Listeners:** `DispatchOutboxToWorkflowListener`.
13. **State Machine:** `draft` -> `active` <-> `paused` -> `archived`.
14. **Frontend components:** Trình thiết kế Workflow dạng Step Builder (Trigger -> Conditions -> Actions) trực quan không code, Bảng Execution Logs.
15. **Validation:** Whitelist trường được phép cập nhật (cấm sửa trực tiếp `grand_total`, `remaining_balance`, `stock_balances`, `sales_status`); giới hạn `depth <= 5`; SSRF check cho URL webhook.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `AUDIT`, `NOTIFICATION`, `ACTIVITY`, `APPROVAL`, `INTEGRATION`, `CUSTOMER_CARE`.
18. **Edge cases:** Workflow A cập nhật Khách hàng kích hoạt Workflow B rồi quay lại kích hoạt Workflow A -> `WorkflowLoopGuardService` chặn ở `depth` / `correlation_id`; server downtime phục hồi không xả hàng loạt hành động hết thời hiệu.
19. **Test cases:** `TC-AUTO-01..06`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 14).
21. **Các vấn đề đã biết:** Cần thiết lập Outbox worker chạy liên tục và giám sát qua health check.
