# Context Phân Hệ: Hợp Đồng (`CONTRACT_CONTEXT.md`)

1. **Mục tiêu:** Quản lý hợp đồng bán hàng (một lần, dài hạn, theo đợt giao, hợp đồng khung), phụ lục, tiến độ thực hiện đơn hàng và nghĩa vụ thanh toán/hiệu lực.
2. **Phạm vi chức năng:** CRUD Hợp đồng & Phụ lục, gắn nhiều Đơn hàng vào một Hợp đồng, theo dõi lịch thanh toán, gia hạn, chấm dứt, thanh lý, lưu trữ file hợp đồng bảo mật, lịch sử phiên bản.
3. **Nghiệp vụ:** Không ghi nhận toàn bộ giá trị hợp đồng thành doanh thu/doanh số ngay khi tạo hợp đồng; không coi hợp đồng đã ký chỉ vì upload file nháp (phải có bước xác nhận ký kết hợp lệ).
4. **Trường dữ liệu:** `contracts` (`code`, `contract_number`, `contract_type` [one_time/long_term/framework/installment], `customer_id`, `representative_contact_id`, `opportunity_id`, `quotation_id`, `signed_date`, `effective_date`, `expiry_date`, `total_value`, `payment_terms`, `delivery_terms`, `warranty_terms`, `payment_schedule_json`, `owner_id`, `status`, `version`), `contract_amendments`, `contract_orders`.
5. **Database relationships:** `Contract` belongsTo `Customer`, `Contact`, `Opportunity`, `Quotation`; hasMany `ContractAmendment`; belongsToMany `Order` (qua `contract_orders`).
6. **Routes:** `/contracts`, `/contracts/create`, `/contracts/{contract}`, `/contracts/{contract}/edit`, `/contracts/{contract}/sign`, `/contracts/{contract}/liquidate`, `/contracts/{contract}/terminate`, `/contracts/{contract}/amendments`, `/contracts/{contract}/link-order` *(Đã triển khai Phase 6)*.
7. **Controllers:** `ContractController`.
8. **Services:** `ContractLifecycleService`, `ContractProgressService`.
9. **Actions:** `SignContractAction`, `RenewContractAction`, `TerminateContractAction`, `LiquidateContractAction`.
10. **Jobs:** `CheckContractExpirationJob`.
11. **Events:** `ContractSigned`, `ContractExpiringSoon`, `ContractLiquidated`.
12. **Listeners:** `NotifyContractExpirationListener`.
13. **State Machine:** `draft` -> `pending_approval` -> `pending_signature` -> `active` -> `liquidated` | `expired` | `terminated` | `cancelled`.
14. **Frontend components:** Danh sách Hợp đồng, Detail View có Tab Đơn hàng liên kết, Phụ lục, Tiến độ giá trị đã đặt/đã giao/đã thu.
15. **Validation:** `expiry_date >= effective_date`; `contract_number` unique; tổng giá trị thực hiện hiển thị đối chiếu từ các đơn hàng hợp lệ.
16. **Công thức:** `progress_rate = SUM(linked_orders.grand_total) / contract.total_value * 100%` (khi `total_value > 0`).
17. **Module phụ thuộc:** `CUSTOMER`, `OPPORTUNITY`, `QUOTATION`, `ORDER`, `NOTIFICATION`, `APPROVAL`.
18. **Edge cases:** Hợp đồng khung có `total_value = 0` hoặc mở, phát sinh nhiều đơn hàng con trong nhiều tháng; phụ lục thay đổi giá trị hợp đồng.
19. **Test cases:** `OrderAndContractTest` (`TC-CONTRACT-01..06`).
20. **Trạng thái phát triển:** `Đã triển khai và kiểm thử (Phase 6)`.
21. **Các vấn đề đã biết:** Tích hợp chữ ký số bên thứ 3 là phase mở rộng phụ thuộc nhà cung cấp hợp pháp.
