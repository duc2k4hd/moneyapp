# RECONCILIATION_CONTEXT — MODULE ĐỐI SOÁT SỐ DƯ & KIỂM TRA LEDGER

## 1. Mục tiêu
Giữ cho số liệu trên Money App khớp chính xác với tiền mặt thực tế và sao kê ngân hàng/ví điện tử/thẻ tín dụng theo thời gian, đồng thời phát hiện giao dịch thiếu, giao dịch trùng hoặc sai lệch Ledger nội bộ.

## 2. Phạm vi
- Phiên đối soát cho từng tài khoản (`reconciliations`): nhập số dư thực tế hiện có (hoặc cuối sao kê), hệ thống tính chênh lệch với số dư hệ thống.
- Đánh dấu từng giao dịch sang `cleared` / `reconciled`.
- Gợi ý giao dịch nghi trùng hoặc nhắc người dùng bổ sung giao dịch còn thiếu.
- Chỉ tạo bút toán điều chỉnh (`balance_adjustment`) có lý do khi không thể tìm ra nguyên nhân.
- Công cụ đối soát kỹ thuật Ledger (`moneyapp:reconcile-ledger`) so sánh `journal_lines` vs `account_balance_projections`.

## 3. Business rules
- **Tuyệt đối không** ghi đè trực tiếp số dư ví bằng số dư thực tế mà không đi qua Ledger.
- Điều chỉnh số dư mặc định hạch toán vào `EQUITY_ADJUSTMENT` (tách riêng, không tự mặc nhiên coi là Thu nhập hay Chi phí tiêu dùng trừ khi người dùng chủ động chọn).
- Nếu xác định được khoản chi bị thiếu (VD: quên nhập ly cà phê 50k), hướng dẫn người dùng tạo giao dịch `expense` đúng danh mục thay vì dùng `balance_adjustment`.
- Giao dịch đã `reconciled` khi sửa/hủy phải cảnh báo rõ ràng cho người dùng.

## 4. Data model & Database relationships
- `reconciliations` (`financial_account_id`, `reconciled_date`, `system_balance_minor`, `actual_balance_minor`, `difference_minor`, `adjustment_transaction_id`, `status`).
- `reconciliation_items` (`reconciliation_id`, `transaction_id`, `previous_status`, `new_status`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `reconciliations.*`, `reconciliations.complete`.
- **Controllers**: `ReconciliationController`.
- **Actions**: `StartReconciliationAction`, `CompleteReconciliationAction`, `CreateBalanceAdjustmentAction`.
- **Commands**: `moneyapp:reconcile-ledger`, `moneyapp:rebuild-balance-projections`.

## 6. Frontend components & Validation
- Views: Màn hình đối soát 2 phần: (Trên) Số dư hệ thống | Số dư thực tế | Chênh lệch; (Dưới) Danh sách giao dịch `unreconciled` kèm checkbox tick đối soát và nút "Thêm giao dịch thiếu" / "Tạo bút toán điều chỉnh".
- Validation: `actual_balance_minor` là số nguyên hợp lệ; nếu `difference_minor != 0` khi hoàn tất bắt buộc chọn tạo giao dịch thiếu hoặc nhập `adjustment_reason`.

## 7. Financial mappings & Công thức tính toán
- $\text{Difference} = \text{ActualBalance} - \text{SystemBalance}$
- Điều chỉnh tăng: `Debit` Tài khoản / `Credit` `EQUITY_ADJUSTMENT`.
- Điều chỉnh giảm: `Debit` `EQUITY_ADJUSTMENT` / `Credit` Tài khoản.

## 8. Module phụ thuộc
- `LEDGER`, `ACCOUNT`, `TRANSACTION`, `CREDIT_CARD`, `AUDIT`.

## 9. Edge cases & Test cases
- **Edge cases**: Vừa đang mở phiên đối soát vừa có giao dịch mới được tạo ở tab khác (`system_balance_minor` thay đổi -> phải kiểm tra lại trước khi chốt); đối soát thẻ tín dụng nhập dư nợ âm/dương đúng chiều.
- **Test cases**: `TC-REC-ACC-01` (số dư hệ thống 5.5M vs thực tế 5.45M -> chênh lệch -50k, tạo điều chỉnh đúng Ledger), `TC-REC-ACC-02` (tick đối soát chuyển `reconciliation_status = reconciled` và cập nhật `reconciled_balance_minor`), `TC-REC-ACC-03` (`reconcile-ledger` phát hiện sai lệch nếu cố tình sửa tay projection).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Bảng `reconciliations`, model `Reconciliation`, `ReconciliationService` (so sánh số dư lịch sử từ `journal_lines`, tùy chọn tạo `BalanceAdjustment` cân bằng Ledger), `ReconciliationController`, `reconciliations/index.blade.php` và tests.
- **Chưa hoàn thành**: Khóa kỳ tài chính nâng cao (nếu cần ở Phase 13).
- **Lỗi đã biết**: Chưa có.
