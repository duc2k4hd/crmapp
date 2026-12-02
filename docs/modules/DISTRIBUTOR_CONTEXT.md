# Context Phân Hệ: Nhà Phân Phối & Đại Lý (`DISTRIBUTOR_CONTEXT.md`)

1. **Mục tiêu:** Quản lý kênh phân phối nhiều cấp (DMS nhẹ trong CRM): Nhà phân phối (NPP), Đại lý, Sell-in, Sell-out, Tồn kho NPP và Chỉ tiêu kênh phân phối.
2. **Phạm vi chức năng:** Danh sách NPP/Đại lý theo cấp & khu vực, Chính sách giá & khuyến mại NPP, Đơn hàng NPP (`distributor_orders`), Trả hàng NPP (`distributor_returns`), Báo cáo Sell-in vs Sell-out, Tồn kho NPP có gắn nguồn dữ liệu.
3. **Nghiệp vụ:** Tách bạch tuyệt đối doanh số Doanh nghiệp bán cho NPP (**Sell-in**) và NPP bán cho Đại lý/Khách cuối (**Sell-out**); không cộng gộp 2 luồng thành doanh thu doanh nghiệp. Ghi rõ nguồn số liệu tồn kho NPP (`manual_input`, `verified`, `synced`), không coi tồn kho NPP là tồn kho thuộc sở hữu doanh nghiệp.
4. **Trường dữ liệu:** `distributors` (`code`, `customer_id`, `tier_level`, `parent_distributor_id`, `territory_id`, `price_policy_id`, `target_quota`, `status`), `distributor_orders` (`code`, `distributor_id`, `order_flow` [sell_in/sell_out], `order_id`, `total_amount`, `status`), `distributor_returns`, `distributor_stock_snapshots` (`distributor_id`, `product_id`, `qty`, `data_source`, `reported_at`).
5. **Database relationships:** `Distributor` belongsTo `Customer`, self `parentDistributor`; hasMany `DistributorOrder`, `DistributorReturn`.
6. **Routes:** `/distributors`, `/distributors/{id}/orders`, `/distributors/{id}/stock` *(Kế hoạch Phase 16)*.
7. **Controllers:** `DistributorController`, `DistributorOrderController`.
8. **Services:** `DistributionChannelReportService`.
9. **Actions:** `PlaceDistributorOrderAction`, `RecordDistributorStockSnapshotAction`.
10. **Jobs:** Không bắt buộc.
11. **Events:** `DistributorOrderPlaced`.
12. **Listeners:** `AuditDistributorListener`.
13. **State Machine:** `distributors.status`: `active` <-> `suspended` | `terminated`.
14. **Frontend components:** Danh sách NPP/Đại lý theo cây cấp bậc & khu vực, Báo cáo đối chiếu Sell-in / Sell-out / Tồn NPP.
15. **Validation:** Ngăn cấu trúc cây `parent_distributor_id` tạo vòng lặp; kiểm tra `order_flow` hợp lệ.
16. **Công thức:** `sell_through_rate = sell_out_qty / (opening_npp_stock + sell_in_qty) * 100%`.
17. **Module phụ thuộc:** `CUSTOMER`, `PRODUCT`, `PRICE_POLICY`, `PROMOTION`, `ORDER`, `CUSTOMER_PORTAL`, `REPORT`.
18. **Edge cases:** Một khách hàng vừa là khách mua trực tiếp vừa là NPP khu vực; tồn kho NPP nhập tay sai cần ghi đè theo snapshot có timestamp mới hơn thay vì xóa lịch sử cũ.
19. **Test cases:** `TC-EXT-03..05`.
20. **Trạng thái phát triển:** `Chưa triển khai` (Kế hoạch Phase 16).
21. **Các vấn đề đã biết:** Cần phối hợp chặt với `CUSTOMER_PORTAL` nếu mở cho NPP tự đặt hàng và tra cứu bảo hành như mô hình MISA.
