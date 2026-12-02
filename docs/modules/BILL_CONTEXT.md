# BILL_CONTEXT — MODULE HÓA ĐƠN VÀ KHOẢN PHẢI THANH TOÁN

## 1. Mục tiêu
Quản lý tập trung toàn bộ các hóa đơn và nghĩa vụ thanh toán (điện, nước, nhà, internet, bảo hiểm, học phí, dịch vụ trực tuyến...), hỗ trợ thanh toán từng phần, liên kết giao dịch có sẵn và nhắc hạn tự động.

## 2. Phạm vi
- Tạo, sửa, hủy hóa đơn với số tiền dự kiến, số tiền thực tế, ngày phát hành, hạn thanh toán (`due_date`), tài khoản thanh toán dự kiến, lịch nhắc (`7`, `3`, `1`, `0` ngày).
- Thanh toán 1 lần hoặc nhiều lần (`bill_payments`).
- Liên kết hóa đơn với một giao dịch `expense` đã nhập thủ công trước đó mà không tạo giao dịch thứ hai.

## 3. Business rules
- 4 trạng thái lưu trữ trong `BillStatus`: `unpaid`, `partial`, `paid`, `cancelled`.
- Trạng thái `overdue` (Quá hạn) được suy ra động khi `today('Asia/Ho_Chi_Minh') > due_date` AND `status IN ('unpaid', 'partial')` AND `remaining_amount > 0`.
- Tuyệt đối không tự động dời `due_date` của hóa đơn quá hạn sang ngày hôm sau.
- Hóa đơn chỉ là khoản nghĩa vụ dự kiến cho đến khi được thanh toán (trừ trường hợp đã ghi nhận vào tài khoản phải trả từ trước — khi thanh toán chỉ trừ nghĩa vụ phải trả, không tính chi phí 2 lần).
- Không gửi nhắc nhở nếu hóa đơn đã `paid` hoặc `cancelled`.

## 4. Data model & Database relationships
- `bills` `1-N` `bill_payments`.
- `bill_payments` `1-1` `transactions` (`transaction_id` UNIQUE FK).
- `bills` `N-1` `payees`, `categories`, `financial_accounts` (`expected_account_id`), `recurring_rules`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `bills.*`, `bills.pay`, `bills.link-transaction`.
- **Controllers**: `BillController`.
- **Actions**: `CreateBillAction`, `PayBillAction`, `LinkExistingTransactionToBillAction`, `CancelBillAction`.
- **Commands**: `moneyapp:process-bill-reminders` (chạy 08:00 hàng ngày, đẩy qua Outbox).

## 6. Frontend components & Validation
- Views: Danh sách hóa đơn theo tab (`Sắp đến hạn`, `Quá hạn`, `Đã thanh toán`, `Tất cả`), modal thanh toán (chọn số tiền thực trả, ví, hoặc chọn "Liên kết giao dịch có sẵn").
- Validation: `amount_minor > 0`, tổng `bill_payments` không vượt `actual_amount_minor ?? expected_amount_minor` (trừ khi cập nhật `actual_amount_minor` thực tế của hóa đơn, ví dụ tiền điện cao hơn dự kiến).

## 7. Financial mappings & Công thức tính toán
- $\text{TargetAmount} = \text{actual\_amount\_minor} ?? \text{expected\_amount\_minor}$
- $\text{RemainingAmount} = \max(0, \text{TargetAmount} - \text{paid\_amount\_minor})$
- Khi thanh toán hóa đơn thường: tạo giao dịch `expense` qua `LedgerPostingService`.

## 8. Module phụ thuộc
- `TRANSACTION`, `RECURRING`, `FORECAST`, `NOTIFICATION`, `CALENDAR`.

## 9. Edge cases & Test cases
- **Edge cases**: Tiền điện dự kiến 800k nhưng hóa đơn thực tế là 950k (cập nhật `actual_amount_minor` lúc thanh toán); thanh toán hóa đơn làm 2 đợt (500k + 450k -> `partial` rồi `paid`); liên kết giao dịch thủ công đã nhập từ 2 ngày trước.
- **Test cases**: `TC-BIL-01` (thanh toán 2 đợt chuyển `unpaid -> partial -> paid`), `TC-BIL-02` (liên kết giao dịch cũ không tạo giao dịch trùng), `TC-BIL-03` (trạng thái `overdue` suy ra chính xác mà không sửa `due_date`).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `BillStatus`, migration & models (`Bill`, `BillPayment`), `BillService` (thanh toán nhiều lần, liên kết giao dịch thủ công, suy ra `overdue`), `BillController`, view `bills/index`, và `BillsAndRecurringTest`.
- **Chưa hoàn thành**: Nhắc nhở hóa đơn qua Outbox Email (Phase 10).
- **Lỗi đã biết**: Chưa có.
