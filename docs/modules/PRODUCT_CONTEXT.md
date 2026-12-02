# Context Phân Hệ: Hàng Hóa (`PRODUCT_CONTEXT.md`)

1. **Mục tiêu:** Quản lý danh mục hàng hóa, sản phẩm, dịch vụ, combo, vật tư, linh kiện với đa đơn vị tính quy đổi, thuế suất, giá sàn/giá trần và cấu hình quản lý tồn kho/doanh số.
2. **Phạm vi chức năng:** Danh mục cha con, Thương hiệu, Đơn vị tính & Quy đổi đơn vị, Serial/Lô/Hạn sử dụng, Dịch vụ (không tính tồn kho), Combo, Cờ ghi doanh số, Import/Export, Tìm kiếm server-side nhanh theo Mã/SKU/Barcode/Model/Tên/Hãng.
3. **Nghiệp vụ:** Dịch vụ không quản lý tồn kho; đổi giá hoặc tên sản phẩm không làm thay đổi snapshot trên báo giá/đơn hàng cũ; cấm xóa sản phẩm đã phát sinh chứng từ (chỉ cho ngừng kinh doanh `discontinued`).
4. **Trường dữ liệu:** `products` (`code`, `sku`, `barcode`, `name`, `english_name`, `model`, `brand_id`, `category_id`, `product_type` [goods/service/combo/material], `base_unit_id`, `sale_price`, `is_tax_inclusive_price`, `purchase_price`, `reference_cost_price`, `floor_price`, `ceiling_price`, `tax_rate`, `tax_type` [taxable/exempt/non_taxable], `track_inventory`, `track_serial`, `track_lot`, `warranty_months`, `expected_lead_days`, `is_sales_recognized`, `sales_recognition_tax_mode`, `origin`, `specifications`, `image_path`, `status`, `version`), `product_categories`, `brands`, `product_units`, `unit_conversions`, `product_tax_rules`.
5. **Database relationships:** `Product` belongsTo `ProductCategory`, `Brand`, `ProductUnit`; hasMany `UnitConversion`, `StockBalance`, `PricePolicyItem`.
6. **Routes:** `/products`, `/product-categories`, `/brands`, `/units`, `/products/search` *(Kế hoạch Phase 4)*.
7. **Controllers:** `ProductController`, `ProductCategoryController`, `BrandController`, `UnitController`.
8. **Services:** `ProductSearchService`, `UnitConversionService`.
9. **Actions:** `CreateProductAction`, `DiscontinueProductAction`, `MergeProductsAction`.
10. **Jobs:** `ImportProductsJob`.
11. **Events:** `ProductPriceUpdated`, `ProductDiscontinued`.
12. **Listeners:** `AuditProductChangeListener`.
13. **State Machine:** `active` <-> `inactive` -> `discontinued`.
14. **Frontend components:** Shared DataTable Hàng hóa, Quick Search Selector cho Báo giá/Đơn hàng/Mobile Full-screen Selector, Tab ĐVT quy đổi & Tồn kho theo kho.
15. **Validation:** `code`, `sku`, `barcode` (nếu có) unique; `floor_price <= sale_price`; hệ số quy đổi ĐVT `> 0`; dịch vụ bắt buộc `track_inventory = false`.
16. **Công thức:** `base_qty = quantity * conversion_factor`.
17. **Module phụ thuộc:** `PRICE_POLICY`, `PROMOTION`, `QUOTATION`, `ORDER`, `INVENTORY`, `WARRANTY`.
18. **Edge cases:** Sửa hệ số quy đổi khi đã có chứng từ kho; bán hàng theo đơn vị thùng quy đổi về đơn vị lẻ trong kho.
19. **Test cases:** `TC-PROD-01..06`.
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 4)` — Đã hoàn tất `products`, `product_categories`, `brands`, `product_units`, `unit_conversions`, `ProductController` (Web + `/api/v1/products/search`), views `pricing/products/*` và kiểm thử qua `ProductAndPricingTest`.
21. **Các vấn đề đã biết:** Ảnh sản phẩm lưu tại `/storage/app/public/products/` với symlink chọn lọc an toàn.
