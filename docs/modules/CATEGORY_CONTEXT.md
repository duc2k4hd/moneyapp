# CATEGORY_CONTEXT — MODULE DANH MỤC THU CHI, TAGS & ĐỐI TÁC

## 1. Mục tiêu
Cung cấp hệ thống phân loại thu chi chuẩn mực Việt Nam hỗ trợ đa cấp (cha-con), ghim danh mục hay dùng, lưu trữ, gộp danh mục an toàn và quản lý Tags / Payees để phục vụ báo cáo chi tiết và ngân sách.

## 2. Phạm vi
- Danh mục Chi mặc định (Ăn Uống, Di Chuyển, Nhà Ở, Mua Sắm, Sức Khỏe, Giáo Dục, Giải Trí, Du Lịch, Gia Đình, Quà Tặng, Dịch Vụ Định Kỳ, Chi Phí Công Việc, Phí Ngân Hàng, Lãi Vay, Chi Phí Khác) kèm các danh mục con chi tiết.
- Danh mục Thu mặc định (Tiền Lương, Thưởng, Làm Thêm, Freelance, Kinh Doanh, Tiền Lãi, Cổ Tức, Quà Tặng, Thu Nhập Khác).
- Tạo, sửa, đổi icon/màu, sắp xếp, ghim, lưu trữ, gộp danh mục (`merge`), tìm kiếm, thống kê.
- Phân loại tính chất chi phí (`fixed` cố định, `variable` biến đổi, `essential` thiết yếu, `discretionary` không thiết yếu).

## 3. Business rules
- Mỗi danh mục gắn với 1 `ledger_account_id` (nhóm `income` hoặc `expense`).
- Chống vòng lặp cha-con (`A -> B -> A`) khi tạo hoặc đổi `parent_id`.
- Không xóa danh mục đã có giao dịch phát sinh; chỉ cho phép `archive` hoặc `merge`.
- Khi gộp danh mục `A` vào `B`: chỉ cho phép gộp cùng `type` (`expense` vào `expense`, `income` vào `income`), chuyển tham chiếu sang `B`, đánh dấu `A.merged_into_id = B.id`, ghi `audit_logs` đầy đủ (hoặc giữ lịch sử mapping).

## 4. Data model & Database relationships
- `categories` (self-referencing `parent_id`, `merged_into_id`, FK `ledger_account_id`).
- `tags` & `transaction_tags` (`N-M` với `transactions`).
- `payees` (`1-N` với `transactions`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `categories.*`, `categories.merge`, `tags.*`, `payees.*`.
- **Controllers**: `CategoryController`, `TagController`, `PayeeController`.
- **Actions**: `CreateCategoryAction`, `MergeCategoryAction`, `ValidateCategoryHierarchyAction`.
- **Seeders**: `DefaultCategoriesSeeder`.

## 6. Frontend components & Validation
- Components: `finance.category-selector` (hiển thị dạng cây trên desktop, lưới icon/bottom sheet trên mobile, ưu tiên danh mục đã ghim/hay dùng).
- Validation: `parent_id` cùng `type` với con, không phải chính nó hoặc hậu duệ của nó.

## 7. Financial mappings & Công thức tính toán
- Danh mục `income` ánh xạ `LedgerAccountType::Income`; danh mục `expense` ánh xạ `LedgerAccountType::Expense`.
- Thống kê theo danh mục cha bao gồm tổng chi tiêu của chính nó cộng toàn bộ các danh mục con trực thuộc.

## 8. Module phụ thuộc
- Phụ thuộc: `LEDGER`, `AUTH`.
- Bị phụ thuộc bởi: `TRANSACTION`, `INCOME`, `EXPENSE`, `BUDGET`, `BILL`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Gộp danh mục đang được gắn trong `budget_rules` hoặc `recurring_rules` (phải cập nhật cả `budget_rules`/`recurring_rules` sang danh mục đích để ngân sách không bị mồ côi); tạo danh mục con của chính danh mục con sâu hơn giới hạn cho phép (giới hạn tối đa 2–3 cấp gọn gàng).
- **Test cases**: `TC-CAT-01` (chặn vòng lặp cha-con), `TC-CAT-02` (gộp danh mục cập nhật giao dịch & ngân sách và ghi audit), `TC-CAT-03` (chặn xóa danh mục đã dùng).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration & Models (`Category`, `Tag`, `Payee`), `DefaultCategoriesService`, `ManageCategoryAction` (chống vòng lặp cha-con, gộp danh mục), `CategoryPolicy`, `CategoryController`, view `categories/index`, và `CategoryManagementTest`.
- **Chưa hoàn thành**: UI quản lý riêng cho `tags` và `payees` (sẽ bổ sung khi mở rộng bộ lọc nâng cao).
- **Lỗi đã biết**: Chưa có.
