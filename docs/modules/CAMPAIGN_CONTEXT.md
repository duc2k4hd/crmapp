# Context Phân Hệ: Chiến Dịch Marketing (`CAMPAIGN_CONTEXT.md`)

1. **Mục tiêu:** Quản lý các chiến dịch tiếp thị/bán hàng đa kênh, chi phí, đối tượng tham gia và đo lường hiệu quả chuyển đổi (CPL, CPA, ROI) không đếm trùng doanh số.
2. **Phạm vi chức năng:** CRUD Chiến dịch (Email, Quảng cáo, Hội thảo, Sự kiện, Telemarketing, Website, Facebook, Zalo, Chăm sóc khách cũ), quản lý ngân sách & chi phí thực tế, danh sách thành viên (`campaign_members`), quản lý consent/unsubscribe, phân tích hiệu quả.
3. **Nghiệp vụ:** Quy định rõ Attribution Model (`first_touch` hoặc `last_touch` cấu hình); một đơn hàng chỉ gán 100% cho 1 chiến dịch chính hoặc phân bổ tổng = 100%, tuyệt đối không cộng 100% giá trị một đơn hàng cho nhiều chiến dịch. Tôn trọng lựa chọn từ chối nhận tin (`unsubscribed`).
4. **Trường dữ liệu:** `campaigns` (`code`, `name`, `campaign_type`, `objective`, `start_date`, `end_date`, `budget_amount`, `actual_cost`, `attribution_model`, `owner_id`, `status`, `version`), `campaign_members` (`campaign_id`, `member_type` [lead/customer/contact], `member_id`, `member_status`, `consent_status`, `unsubscribed_at`), `campaign_attributions` (`campaign_id`, `order_id`, `attribution_weight`, `attributed_sales_amount`).
5. **Database relationships:** `Campaign` hasMany `CampaignMember`, `CampaignAttribution`, `LeadPool`, `Lead`, `Opportunity`.
6. **Routes:** `/campaigns`, `/campaigns/{id}/members`, `/campaigns/{id}/analytics` *(Kế hoạch Phase 12)*.
7. **Controllers:** `CampaignController`.
8. **Services:** `CampaignAttributionService`, `CampaignRoiService`.
9. **Actions:** `AddCampaignMembersAction`, `RecordCampaignUnsubscribeAction`.
10. **Jobs:** `SendCampaignEmailBatchJob`, `RecalculateCampaignMetricsJob`.
11. **Events:** `CampaignLaunched`, `CampaignMemberUnsubscribed`.
12. **Listeners:** `AttributeOrderToCampaignListener`.
13. **State Machine:** `planned` -> `active` -> `paused` -> `completed` | `cancelled`.
14. **Frontend components:** Shared DataTable Chiến dịch, Trang chi tiết Chiến dịch với KPI Strip (Ngân sách, Chi phí, CPL, CPA, Doanh số, ROI) & Tab Thành viên.
15. **Validation:** `end_date >= start_date`; `budget_amount >= 0`; lọc bỏ toàn bộ địa chỉ đã unsubscribe trước khi gửi email hàng loạt.
16. **Công thức:** Xem [REPORT_FORMULAS.md](../REPORT_FORMULAS.md) mục 5 (`CPL`, `CPA`, `ROI`).
17. **Module phụ thuộc:** `LEAD_POOL`, `LEAD`, `CUSTOMER`, `OPPORTUNITY`, `SALES_RECOGNITION`, `NOTIFICATION`, `REPORT`.
18. **Edge cases:** Khách hàng từ chiến dịch A và chiến dịch B đều tương tác trước khi mua -> tuân thủ đúng `attribution_model`, không nhân đôi ROI.
19. **Test cases:** `MarketingCampaignTest` (`TC-MKT-01..05`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 12)`.
21. **Các vấn đề đã biết:** Cần trang public xử lý link unsubscribe an toàn bằng token ký số.
