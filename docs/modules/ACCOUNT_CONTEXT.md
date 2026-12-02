# ACCOUNT_CONTEXT — MODULE TÀI KHOẢN TÀI CHÍNH TỔNG QUÁT

## 1. Mục tiêu
Quản lý vòng đời mọi loại tài khoản tài chính (tạo mới, ghi nhận số dư ban đầu qua Ledger, cấu hình phạm vi tính tài sản/tiền khả dụng, đóng/lưu trữ an toàn) bảo đảm mọi tài khoản đều gắn chặt với một `ledger_account`.

## 2. Phạm vi
- Hỗ trợ 10 loại tài khoản: `cash`, `bank`, `ewallet`, `saving`, `investment`, `credit_card`, `receivable`, `payable`, `other_asset`, `custom`.
- Quản lý thông tin định danh (tên, tổ chức, 4 số cuối, icon, màu, tiền tệ, ngưỡng số dư thấp, ghi chú), không lưu mật khẩu/PIN/OTP/CVV ngân hàng.
- Lưu trữ (`archive`), đóng (`closed`), khôi phục (`restore`).

## 3. Business rules
- Khi tạo tài khoản có `opening_balance_minor != 0`, hệ thống tạo đồng thời `LedgerAccount`, `FinancialAccount`, giao dịch `opening_balance`, và bút toán đối ứng `EQUITY_OPENING`.
- Không cho phép sửa thẳng `opening_balance_minor` sau khi đã phát sinh giao dịch khác.
- Không được xóa tài khoản đã từng phát sinh bút toán/giao dịch.
- Khi đóng tài khoản còn số dư khác `0`, phải cảnh báo rõ và yêu cầu xác nhận chuyển số dư hoặc giữ số dư lịch sử.
- Tài khoản đã đóng vẫn xuất hiện trong báo cáo lịch sử tại các kỳ mà tài khoản đó hoạt động.

## 4. Data model & Database relationships
- `financial_accounts` `1-1` `ledger_accounts` (`ledger_account_id` UNIQUE FK).
- `financial_accounts` `1-1` `account_balance_projections`.
- `financial_accounts` `N-1` `currencies` (`currency_code`).
- `financial_accounts` `1-N` `transactions` (`source_account_id`, `destination_account_id`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `accounts.index`, `accounts.create`, `accounts.store`, `accounts.show`, `accounts.edit`, `accounts.update`, `accounts.archive`, `accounts.restore`.
- **Controllers**: `FinancialAccountController`.
- **Actions**: `CreateFinancialAccountAction`, `UpdateFinancialAccountAction`, `ArchiveFinancialAccountAction`, `RestoreFinancialAccountAction`.
- **Events**: `FinancialAccountCreated`, `FinancialAccountArchived`.

## 6. Frontend components & Validation
- Components: `finance.account-balance-card`, `finance.account-selector`, `ui.modal`, `ui.confirmation-dialog`.
- Validation: `StoreFinancialAccountRequest` (`name` required max 120, `account_type` in Enum, `last_four` digits:4 nullable, `opening_balance_minor` integer, `opening_date` date).

## 7. Financial mappings & Công thức tính toán
- Tài sản (`cash`, `bank`, `ewallet`, `saving`, `investment`, `receivable`, `other_asset`) -> `LedgerAccountType::Asset`.
- Nợ (`credit_card`, `payable`) -> `LedgerAccountType::Liability`.
- `opening_balance`: Debit Asset / Credit `EQUITY_OPENING` (nếu Asset > 0); hoặc Debit `EQUITY_OPENING` / Credit Liability (nếu nợ đầu kỳ > 0).

## 8. Module phụ thuộc
- Phụ thuộc: `LEDGER`, `SETTINGS`, `AUTH`.
- Bị phụ thuộc bởi: `WALLET`, `TRANSACTION`, `CREDIT_CARD`, `DEBT`, `SAVING`, `RECONCILIATION`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Đóng ví mặc định đang cấu hình trong `user_settings`; tạo tài khoản có số dư âm đầu kỳ (nợ đầu kỳ); sửa tên tài khoản không được làm đổi tên sai lệch báo cáo lịch sử bất hợp lệ.
- **Test cases**: `TC-ACC-01` (số dư ban đầu ghi vào `EQUITY_OPENING`, không tăng Thu nhập), `TC-ACC-02` (chặn xóa tài khoản đã có giao dịch), `TC-ACC-03` (cảnh báo khi đóng tài khoản còn tiền).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration & Model `FinancialAccount`, `FinancialAccountPolicy`, `CreateFinancialAccountAction` (opening balance vào `EQUITY_OPENING`), `UpdateFinancialAccountAction` (optimistic locking `version`), `ArchiveFinancialAccountAction` & `RestoreFinancialAccountAction`, `FinancialAccountController`, FormRequests, Blade views `accounts/*`, và `FinancialAccountTest`.
- **Chưa hoàn thành**: Sắp xếp thứ tự kéo thả `sort_order` từ UI (sẽ bổ sung kèm Quick Add).
- **Lỗi đã biết**: Chưa có.
