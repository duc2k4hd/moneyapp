# TRANSFER_CONTEXT — MODULE CHUYỂN TIỀN NỘI BỘ

## 1. Mục tiêu
Ghi nhận chính xác sự dịch chuyển tiền giữa các ví/tài khoản thuộc sở hữu cá nhân (ví dụ: Rút ATM từ Ngân hàng về Tiền mặt, Nạp ví MoMo, Chuyển giữa hai ngân hàng) mà không làm sai lệch báo cáo Thu nhập và Chi phí.

## 2. Phạm vi
- Chuyển tiền giữa hai `financial_accounts` (`source_account_id` -> `destination_account_id`).
- Hỗ trợ ghi nhận phí chuyển khoản/phí rút ATM kèm theo (`fee_amount_minor`).
- Hỗ trợ ghép hai dòng sao kê đối ứng thành một giao dịch `transfer` khi Import.

## 3. Business rules
- `source_account_id !== destination_account_id`.
- Chuyển tiền nội bộ giữa các tài khoản cùng loại `Asset` **tuyệt đối không** tính là Thu nhập hay Chi phí.
- Phí giao dịch (`fee_amount_minor > 0`) được tách thành dòng `Debit EXPENSE_BANK_FEE` trong cùng một `JournalEntry`, tính vào Chi phí Ngân hàng.
- Nếu chuyển tiền khác loại tiền tệ (VD: VND -> USD), lưu tỷ giá quy đổi tại thời điểm chuyển để `base_amount_minor` của Debit và Credit cân bằng tuyệt đối.
- Không tồn tại trạng thái ghi nhận tiền ra ở ví nguồn mà chưa ghi nhận tiền vào ở ví đích.

## 4. Data model & Database relationships
- `transactions` (`type = 'transfer'`, `source_account_id`, `destination_account_id`, `amount_minor`, `fee_amount_minor`, `cash_flow_group = 'internal_transfer'`).
- 1 `JournalEntry` gồm 2 dòng (hoặc 3 dòng nếu có phí).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: Tạo/sửa qua `transactions.store` hoặc tab Chuyển Tiền trong Quick Add.
- **Actions**: `CreateTransferAction` (gọi qua `CreateTransactionAction`), `MatchImportedTransferAction`.

## 6. Frontend components & Validation
- Components: `finance.transaction-quick-create` (tab Chuyển Tiền với bộ chọn Ví Nguồn -> Ví Đích và nút đảo chiều nhanh `⇄`).
- Validation: `destination_account_id` `different:source_account_id`, cả 2 thuộc quyền sở hữu của user và ở trạng thái `active`.

## 7. Financial mappings & Công thức tính toán
- Không phí: `Debit` Ví Đích (`amount`) / `Credit` Ví Nguồn (`amount`).
- Có phí (VD rút ATM `2.000.000`, phí `5.000`): `Debit` Tiền mặt `2.000.000` + `Debit` `EXPENSE_BANK_FEE` `5.000` / `Credit` Ngân hàng `2.005.000`.

## 8. Module phụ thuộc
- `TRANSACTION`, `LEDGER`, `ACCOUNT`, `CASH_FLOW`, `IMPORT_EXPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Chuyển từ ví nguồn sang chính nó; rút ATM có phí làm số dư ví nguồn âm nếu không đủ cả gốc + phí; lỗi DB giữa lúc trừ ví nguồn và cộng ví đích (phải rollback toàn bộ).
- **Test cases**: `TC-TRF-01` (Rút ATM 2M + phí 5k: Bank giảm 2.005k, Cash tăng 2.000k, Expense tăng 5k, Income = 0), `TC-TRF-02` (chặn chuyển cùng ví).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Nghiệp vụ chuyển tiền nội bộ (`TransactionType::Transfer`, `SavingTransfer`) trong `TransactionLedgerMapper`, loại trừ chuyển nội bộ trong `CashFlowService`, tab chuyển tiền trên `QuickCreateTransaction` và tests.
- **Chưa hoàn thành**: Không còn hạng mục cốt lõi.
- **Lỗi đã biết**: Chưa có.
