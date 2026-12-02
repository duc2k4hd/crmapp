# Quy Hoạch Hệ Thống Routes (`ROUTES.md`)

Toàn bộ routes CRM nằm sau middleware `auth`, `verified`/2FA (nếu bật) và mang meta `noindex, nofollow`.

## 1. Web Routes Chính (`/`)
- `/login`, `/logout`, `/forgot-password`, `/reset-password`, `/two-factor-challenge`
- `/` -> Redirect tới `/dashboard`
- `/dashboard` -> Tổng Quan Kinh Doanh (`dashboard.index`)
- `/tasks` -> Công Việc Hôm Nay & Quản Lý Nhiệm Vụ (`tasks.index`)
- `/calendar` -> Lịch Làm Việc (`calendar.index`)
- `/notifications` -> Trung Tâm Thông Báo (`notifications.index`)

## 2. Nhóm CRM Core (`/crm/...`)
- `/lead-pools` (`lead-pools.*`) — Ao Cơ Hội + `POST /{id}/claim`, `POST /{id}/convert`
- `/leads` (`leads.*`) — Tiềm Năng + `GET /{id}/convert`, `POST /{id}/convert`, `POST /merge`
- `/customers` (`customers.*`) — Khách Hàng 360 + `POST /merge`, địa chỉ con
- `/contacts` (`contacts.*`) — Liên Hệ
- `/activities` (`activities.*`) — Hoạt Động (Cuộc gọi, Lịch hẹn, Nhiệm vụ, Ghi chú)

## 3. Nhóm Bán Hàng (`/sales/...`)
- `/opportunities` (`opportunities.*`) — Danh sách & `/opportunities/kanban`
- `/quotations` (`quotations.*`) — Báo Giá + `/{id}/pdf`, `/{id}/send`, `/{id}/revise`, `/{id}/convert-order`
- `/orders` (`orders.*`) — Đơn Hàng + `/{id}/confirm`, `/{id}/request-sales-recognition`, `/{id}/approve-sales-recognition`, `/{id}/reject-sales-recognition`, `/{id}/cancel-sales-recognition`
- `/contracts` (`contracts.*`) — Hợp Đồng & Phụ Lục
- `/invoices` (`invoices.*`) & `/invoice-requests` — Đề Nghị Xuất & Hóa Đơn
- `/deliveries` (`deliveries.*`) — Giao Hàng & Xuất Kho
- `/sales-returns` (`sales-returns.*`) — Trả Lại Hàng Bán
- `/receivables` (`receivables.*`) & `/payments` (`payments.*`) — Công Nợ & Thực Thu

## 4. Nhóm Hàng Hóa & Giá
- `/products` (`products.*`), `/product-categories`, `/brands`, `/units`
- `/price-policies` (`price-policies.*`)
- `/promotions` (`promotions.*`)
- `/warehouses` (`warehouses.*`), `/stock-movements`
- `/purchase-requests` (`purchase-requests.*`)

## 5. Nhóm CSKH, Marketing, Mở Rộng & Quản Trị
- `/campaigns`, `/care-cards`, `/consultation-cards`, `/support-tickets`, `/warranties`
- `/sales-projects`, `/partners`, `/competitors`, `/suppliers`, `/distributors`, `/field-sales`
- `/portal/*` — Cổng thông tin khách hàng (auth guard `portal` tách biệt hoàn toàn)
- `/targets`, `/reports/*`, `/workflows`, `/approvals`, `/custom-fields`, `/document-templates`, `/import-export`, `/audit-logs`, `/settings/*`, `/backups`
- `/files/protected/{attachment}` — Controller phục vụ file riêng tư có kiểm tra Policy.
- `/q/{token}` — Public secure link xem báo giá (token ngẫu nhiên, có hạn dùng, thu hồi được).

## 6. API Routes (`/api/v1/...`)
- `/api/v1/health`
- `/api/v1/search` (Global Search internal)
- `/api/v1/lead-pools/ingest` (Inbound API có API Key + Idempotency)
- `/api/v1/webhooks/{provider}` (Inbound Webhook có HMAC + Replay guard)
- `/api/v1/customers`, `/api/v1/products`, `/api/v1/orders`, `/api/v1/invoices`, `/api/v1/payments`
