# Context Phân Hệ: Tích Hợp API & Webhooks (`INTEGRATION_CONTEXT.md`)

1. **Mục tiêu:** Cung cấp nền tảng API `/api/v1/` và bộ adapter tích hợp chuẩn mực, bảo mật và có khả năng đối soát cho Webform, Website bán hàng, Kế toán/ERP, Hóa đơn điện tử, Kho, Tổng đài, Vận chuyển.
2. **Phạm vi chức năng:** Quản lý kết nối (`integrations`), API credentials (mã hóa), `external_record_mappings`, Inbound Webhooks có HMAC + replay guard + idempotency, Outbound Sync qua Queue/Outbox, Sync logs (che secrets), Reconciliation đối soát sai lệch.
3. **Nghiệp vụ:** Tuân thủ tuyệt đối [INTEGRATION_RULES.md](../INTEGRATION_RULES.md) và [Source of Truth Matrix](../research/INTEGRATION_DEPENDENCIES.md). Không giả lập tích hợp thành công khi chưa có API thật; CRM core hoạt động độc lập 100% khi tắt toàn bộ tích hợp.
4. **Trường dữ liệu:** `integrations` (`provider`, `name`, `credentials_encrypted`, `scopes_json`, `source_of_truth_config`, `sync_direction`, `is_active`, `last_synced_at`), `external_record_mappings` (`integration_id`, `entity_type`, `internal_id`, `external_id`, `last_payload_hash`, `last_synced_at`), `sync_logs`, `webhook_events` (`provider`, `event_id`, `signature_valid`, `payload_json`, `status`, `processed_at`), `outbox_messages`, `idempotency_keys`.
5. **Database relationships:** `Integration` hasMany `ExternalRecordMapping`, `SyncLog`, `WebhookEvent`.
6. **Routes:** `/settings/integrations`, `/api/v1/webhooks/{provider}`, `/api/v1/*` *(Kế hoạch Phase 15)*.
7. **Controllers:** `IntegrationController`, `Api\V1\WebhookController`.
8. **Services:** `WebhookSignatureVerifier`, `SsrfSafeHttpClient`, `PayloadHashGuard`, `IntegrationReconciliationService`.
9. **Actions:** `RegisterIntegrationAction`, `ProcessInboundWebhookAction`, `PushOutboundSyncAction`.
10. **Jobs:** `ProcessWebhookEventJob`, `DispatchOutboxMessagesJob`, `ReconcileIntegrationsJob`.
11. **Events:** `IntegrationSyncFailed`, `ReconciliationMismatchDetected`.
12. **Listeners:** `NotifyAdminOnSyncFailureListener`.
13. **State Machine:** `webhook_events.status`: `received` -> `queued` -> `processed` | `ignored_duplicate` | `failed`.
14. **Frontend components:** Màn hình Cài đặt Tích hợp (nhập key, test kết nối thật, bảng ánh xạ dữ liệu, Sync Logs & Nút đối soát).
15. **Validation:** HMAC signature match, timestamp replay window (<= 5 phút), SSRF IP/DNS guard.
16. **Công thức:** Không áp dụng.
17. **Module phụ thuộc:** `LEAD_POOL`, `CUSTOMER`, `PRODUCT`, `ORDER`, `INVENTORY`, `INVOICE`, `PAYMENT`, `AUDIT`, `NOTIFICATION`.
18. **Edge cases:** Nhận cùng webhook `event_id` 3 lần liên tiếp; đồng bộ 2 chiều khách hàng bị vòng lặp cập nhật -> chặn bằng `last_payload_hash`.
19. **Test cases:** `TC-INT-01..08`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 15).
21. **Các vấn đề đã biết:** Chỉ triển khai connector cụ thể (AMIS Kế toán, e-Invoice, VoIP, Zalo OA) khi có đặc tả API chính thức và credentials hợp lệ.
