# Kiến Trúc Hệ Thống (Architecture)

## 1. Kiến Trúc Tổng Thể: Modular Monolith Trên Laravel 13
Hệ thống áp dụng **Modular Monolith** nhằm đảm bảo tốc độ thực thi cao, transaction DB nguyên tử xuyên module khi cần (như Chuyển đổi Tiềm năng, Chốt đơn, Trả hàng), đồng thời tách biệt ranh giới trách nhiệm rõ ràng.

```
┌─────────────────────────────────────────────────────────────────────────┐
│                    Presentation Layer (Blade + Livewire + Alpine)       │
│  Desktop Shell (Sidebar/Topbar/DataTable) | Mobile Shell | PWA | API v1 │
└───────────────────────────────┬─────────────────────────────────────────┘
                                │ FormRequest / Policy / Middleware
┌───────────────────────────────▼─────────────────────────────────────────┐
│                    Application Layer (Actions & Services)               │
│  ConvertLeadAction | CreateQuotationAction | ConfirmOrderAction         │
│  PricingEngine | PriceResolutionService | StateMachineExecutor          │
└───────────────────────────────┬─────────────────────────────────────────┘
                                │ DB::transaction + lockForUpdate
┌───────────────────────────────▼─────────────────────────────────────────┐
│                    Domain & Ledger Layer                                │
│  CRM Core | Sales | Inventory Ledger | Sales Recognition Ledger | AR    │
└───────────┬───────────────────────────────────────────┬─────────────────┘
            │                                           │ Outbox Pattern
┌───────────▼──────────────┐               ┌────────────▼─────────────────┐
│ MySQL 9.1 (InnoDB)       │               │ Async Workers & Scheduler    │
│ Sequences, Snapshots,    │               │ Workflows, Emails, Exports,  │
│ Audit Logs, Projections  │               │ Webhooks, Reconciliations    │
└──────────────────────────┘               └──────────────────────────────┘
```

---

## 2. Tổ Chức Thư Mục Mã Nguồn Dự Kiến
```
app/
├── Console/Commands/           # Scheduler commands (crmapp:*)
├── Domains/                    # Logic nghiệp vụ chia theo miền
│   ├── Auth/
│   ├── CrmCore/                # LeadPool, Lead, Customer, Contact, Merge
│   ├── Sales/                  # Pipeline, Opportunity, Quotation, Order, Contract
│   ├── Pricing/                # Product, PricePolicy, Promotion, PricingEngine
│   ├── SalesRecognition/       # Ledger ghi nhận & hủy doanh số
│   ├── Inventory/              # Warehouse, StockLedger, Reservation, Delivery, PR
│   ├── Finance/                # Invoice, Payment, Receivable, SalesReturn
│   ├── CustomerCare/           # Activity, CareCard, ConsultCard, Ticket, Warranty
│   ├── Marketing/              # Campaign, Attribution
│   ├── Extended/               # SalesProject, Partner, Competitor, Supplier, NPP, Route, Portal
│   ├── Reporting/              # Dashboard, Target, ReportFormulas
│   ├── Automation/             # Workflow, Approval, CustomField, DocumentTemplate
│   └── System/                 # NumberSequence, Audit, Notification, ImportExport, Backup
├── Http/
│   ├── Controllers/            # Web & API v1 Controllers (mỏng, không chứa business logic)
│   ├── Requests/               # FormRequests validation
│   └── Middleware/
├── Livewire/                   # Interactive components (DataTable, QuotationForm, Kanban, GlobalSearch)
├── Models/                     # Eloquent Models
├── Policies/                   # Authorization Policies
└── Support/                    # Decimal helper, Date/Currency formatter, Outbox dispatcher
```

---

## 3. Các Cơ Chế Kiến Trúc Trọng Yếu
1. **Unified Pricing Engine:** Một dịch vụ tính toán duy nhất dùng `bcmath` / `brick/math` (hoặc decimal helper chính xác), tuyệt đối không copy công thức sang nhiều nơi.
2. **State Machine tập trung:** Mọi chuyển đổi trạng thái phải đi qua Action kiểm tra điều kiện tiên quyết, khóa dòng và ghi lịch sử chuyển đổi.
3. **Transactional Outbox (`outbox_messages`):** Khi commit một nghiệp vụ quan trọng (Ví dụ: `OrderConfirmed`, `QuotationSent`, `PaymentVerified`), sự kiện được ghi vào bảng `outbox_messages` trong cùng DB transaction. Worker đọc outbox để kích hoạt Workflow, Email, Webhook sau khi commit thành công.
4. **Concurrency Control:**
   - Sinh mã chứng từ dùng `number_sequences` với `SELECT ... FOR UPDATE`.
   - Cập nhật chứng từ dùng cột `version` (Optimistic Locking) trả lỗi 409 nếu có người khác vừa cập nhật.
   - Giữ hàng kho, chuyển đổi Lead, sinh đơn từ báo giá, phân bổ thanh toán dùng `lockForUpdate()` + `idempotency_key`.
5. **Snapshot Isolation:** Mọi dòng hàng hóa, thông tin khách hàng, địa chỉ, chính sách giá, thuế suất được sao chép snapshot tại thời điểm phát hành/xác nhận chứng từ.
6. **Cache Policy:** Cache chỉ phục vụ tăng tốc đọc dữ liệu cấu hình/danh mục ổn định hoặc projection có thể rebuild; **không bao giờ** phụ thuộc cache để giữ tính toàn vẹn tài chính hay tồn kho.
