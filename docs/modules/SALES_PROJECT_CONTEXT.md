# Context Phân Hệ: Dự Án Bán Hàng (`SALES_PROJECT_CONTEXT.md`)

1. **Mục tiêu:** Quản lý các thương vụ B2B quy mô lớn hoặc dự án kéo dài nhiều giai đoạn, quy tụ nhiều cơ hội, báo giá, hợp đồng, đơn hàng và các bên liên quan tại một đầu mối.
2. **Phạm vi chức năng:** CRUD Dự án bán hàng, quản lý Chủ đầu tư/Khách hàng/Đối tác/Nhà thầu/Đối thủ, mốc công việc (milestones), tài liệu, thống kê tổng hợp dự án.
3. **Nghiệp vụ:** Tuyệt đối **không** cộng dồn giá trị cơ hội + báo giá + hợp đồng + đơn hàng thành tổng giá trị dự án (tránh đếm trùng gấp 3–4 lần). Mỗi chỉ số (Giá trị dự toán, Giá trị đã ký/chốt, Doanh số, Thực thu, Công nợ) được thống kê tách bạch từ đúng nguồn chuẩn của nó.
4. **Trường dữ liệu:** `sales_projects` (`code`, `name`, `customer_id`, `investor_name`, `estimated_value`, `start_date`, `end_date`, `stage`, `status`, `owner_id`, `milestones_json`, `notes`, `version`), bảng liên kết `sales_project_stakeholders` (`sales_project_id`, `entity_type` [partner/competitor/contractor], `entity_id`, `role`).
5. **Database relationships:** `SalesProject` belongsTo `Customer`, `User`; hasMany `Opportunity`, `Quotation`, `Contract`, `Order`.
6. **Routes:** `/sales-projects`, `/sales-projects/{id}` *(Kế hoạch Phase 16)*.
7. **Controllers:** `SalesProjectController`.
8. **Services:** `SalesProjectSummaryService`.
9. **Actions:** `CreateSalesProjectAction`, `UpdateProjectMilestoneAction`.
10. **Jobs:** Không bắt buộc.
11. **Events:** `SalesProjectUpdated`.
12. **Listeners:** `AuditProjectListener`.
13. **State Machine:** `planning` -> `bidding` -> `awarded` -> `executing` -> `completed` | `lost` | `on_hold` | `cancelled`.
14. **Frontend components:** Màn hình chi tiết Dự án với Progress Milestones và các Tab Cơ hội/Báo giá/Hợp đồng/Đơn hàng/Công nợ/Đối tác-Đối thủ.
15. **Validation:** `end_date >= start_date`; `estimated_value >= 0`.
16. **Công thức:** `contracted_value = SUM(contracts.total_value)` hoặc `SUM(confirmed_orders.grand_total)` (tách bạch rõ trên UI).
17. **Module phụ thuộc:** `CUSTOMER`, `OPPORTUNITY`, `QUOTATION`, `CONTRACT`, `ORDER`, `PARTNER`, `COMPETITOR`.
18. **Edge cases:** Dự án có 1 hợp đồng chính và 4 đơn hàng con đặt theo từng đợt -> tính tiến độ theo đơn hàng thực tế mà không cộng trùng với hợp đồng.
19. **Test cases:** `TC-EXT-01..02`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 16).
21. **Các vấn đề đã biết:** Chưa có.
