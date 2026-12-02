# Quy Tắc Tích Hợp & API (`INTEGRATION_RULES.md`)

## 1. API Versioning & Chuẩn Giao Tiếp
- Toàn bộ REST API đặt dưới prefix `/api/v1/`.
- Sử dụng Token Authentication (Bearer Token / Sanctum khi triển khai) với scope phân quyền theo tích hợp.
- Response chuẩn JSON với HTTP status code chính xác (`200`, `201`, `400`, `401`, `403`, `404`, `409`, `422`, `429`).

## 2. Bảo Mật Webhook Đến (Inbound Webhooks)
- Bắt buộc xác minh chữ ký HMAC-SHA256 trong header (`X-Signature`).
- Kiểm tra timestamp (`X-Timestamp`) trong cửa sổ cho phép (VD: ±5 phút) để chống replay attack.
- Lưu `webhook_events` với `(provider, event_id)` UNIQUE. Nếu nhận lại sự kiện đã xử lý -> trả `200 OK` idempotent, không tạo dữ liệu trùng.
- Đẩy xử lý vào Queue ngay sau khi xác thực và lưu event.

## 3. Bảo Mật Webhook Đi & Gọi Ra Ngoài (Outbound Integrations)
- **Chống SSRF:** Cấm tuyệt đối URL đích trỏ tới IP nội bộ (`127.0.0.0/8`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `169.254.169.254`), chỉ cho phép `https://` trên môi trường production.
- Timeout kết nối ngắn (VD: 5–10s), retry với exponential backoff, ghi `sync_logs` (che/loại bỏ toàn bộ secret, token, password khỏi payload log).

## 4. Đồng Bộ Dữ Liệu & Chống Vòng Lặp
- Tham chiếu bảng **Source of Truth Matrix** trong [INTEGRATION_DEPENDENCIES.md](research/INTEGRATION_DEPENDENCIES.md).
- Mọi bản ghi đồng bộ dùng `external_record_mappings` (`provider`, `entity_type`, `internal_id`, `external_id`, `last_payload_hash`, `last_synced_at`).
- Nếu payload hash mới trùng `last_payload_hash` -> bỏ qua không phát sự kiện đồng bộ ngược (chống vòng lặp vô hạn khi sync 2 chiều).
- Không kích hoạt connector thật khi chưa có tài liệu API và credentials hợp lệ từ người dùng.
