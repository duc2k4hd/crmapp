# Sơ Đồ Quan Hệ Thực Thể (ERD)

```mermaid
erDiagram
    users ||--o{ lead_pools : owns
    users ||--o{ leads : owns
    users ||--o{ customers : owns
    lead_pools ||--o| leads : converts_to
    leads ||--o| lead_conversions : records
    lead_conversions }o--o| customers : creates_or_links
    lead_conversions }o--o| contacts : creates_or_links
    lead_conversions }o--o| opportunities : creates_or_links

    customers ||--o{ customer_addresses : has
    customers ||--o{ customer_contacts : links
    contacts ||--o{ customer_contacts : belongs_to

    sales_pipelines ||--|{ pipeline_stages : contains
    customers ||--o{ opportunities : has
    pipeline_stages ||--o{ opportunities : currently_at
    opportunities ||--o{ opportunity_stage_histories : logs

    customers ||--o{ quotations : receives
    opportunities ||--o{ quotations : generates
    quotations ||--|{ quotation_revisions : versions
    quotation_revisions ||--|{ quotation_lines : contains

    quotations ||--o{ quotation_order_allocations : converts
    orders ||--o{ quotation_order_allocations : receives
    customers ||--o{ orders : places
    contracts ||--o{ contract_orders : groups
    orders ||--o{ contract_orders : belongs_to
    orders ||--|{ order_lines : contains

    orders ||--o{ sales_recognition_requests : requests
    orders ||--o{ sales_recognition_entries : records
    sales_recognition_entries ||--o{ sales_recognition_allocations : splits
    sales_recognition_entries ||--o{ sales_recognition_reversals : reverses

    warehouses ||--o{ stock_balances : tracks
    warehouses ||--o{ stock_movements : logs
    orders ||--o{ stock_reservations : holds
    orders ||--o{ deliveries : ships
    deliveries ||--|{ delivery_lines : contains

    orders ||--o{ invoice_order_allocations : bills
    invoices ||--o{ invoice_order_allocations : covers
    invoices ||--|{ invoice_lines : contains

    customers ||--o{ receivables : owes
    customers ||--o{ payments : pays
    payments ||--|{ payment_allocations : allocates
    receivables ||--o{ payment_allocations : settles

    orders ||--o{ sales_returns : returns
    sales_returns ||--|{ sales_return_lines : contains
    sales_returns ||--o{ sales_return_receipts : receives
```

## Nhóm Bảng Toàn Hệ Thống (Danh Sách Chuẩn Đề Xuất)
- **Identity:** `users`, `user_settings`, `departments`, `sessions`
- **CRM Core:** `lead_pools`, `leads`, `lead_sources`, `lead_scores`, `lead_conversions`, `customers`, `customer_addresses`, `contacts`, `customer_contacts`, `customer_groups`, `customer_types`, `customer_merges`, `tags`, `taggables`, `activities`, `activity_relations`, `activity_reminders`, `notes`
- **Sales:** `sales_pipelines`, `pipeline_stages`, `opportunities`, `opportunity_products`, `opportunity_stage_histories`, `quotations`, `quotation_revisions`, `quotation_lines`, `orders`, `order_lines`, `quotation_order_allocations`, `contracts`, `contract_amendments`, `contract_orders`
- **Pricing:** `products`, `product_categories`, `brands`, `product_units`, `unit_conversions`, `product_prices`, `product_tax_rules`, `price_policies`, `price_policy_items`, `promotions`, `promotion_rules`, `applied_promotions`, `currencies`, `exchange_rates`
- **Sales Recognition:** `sales_recognition_requests`, `sales_recognition_entries`, `sales_recognition_allocations`, `sales_recognition_reversals`
- **Inventory & Delivery:** `warehouses`, `warehouse_locations`, `stock_movements`, `stock_balances`, `stock_reservations`, `product_serials`, `product_lots`, `deliveries`, `delivery_lines`, `purchase_requests`, `purchase_request_lines`
- **Finance:** `invoice_requests`, `invoices`, `invoice_lines`, `invoice_order_allocations`, `receivables`, `receivable_adjustments`, `payments`, `payment_allocations`, `refunds`, `sales_returns`, `sales_return_lines`, `sales_return_receipts`
- **Customer Care & Extended:** `campaigns`, `campaign_members`, `campaign_attributions`, `care_cards`, `consultation_cards`, `support_tickets`, `ticket_messages`, `warranties`, `warranty_claims`, `sales_projects`, `partners`, `competitors`, `suppliers`, `distributors`, `distributor_orders`, `distributor_returns`, `sales_routes`, `route_visits`, `customer_portal_accounts`
- **Targets, Automation, Integration, System:** `sales_targets`, `target_allocations`, `target_measurements`, `report_definitions`, `report_snapshots`, `workflows`, `workflow_versions`, `workflow_conditions`, `workflow_actions`, `workflow_executions`, `approval_processes`, `approval_steps`, `approval_requests`, `approval_decisions`, `custom_fields`, `custom_field_values`, `module_layouts`, `document_templates`, `integrations`, `external_record_mappings`, `sync_logs`, `webhook_events`, `outbox_messages`, `idempotency_keys`, `attachments`, `audit_logs`, `notifications`, `notification_preferences`, `notification_deliveries`, `email_templates`, `email_logs`, `import_batches`, `import_rows`, `export_batches`, `saved_views`, `saved_filters`, `number_sequences`, `scheduler_runs`, `jobs`, `failed_jobs`, `job_batches`.
