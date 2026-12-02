# WALLET_CONTEXT — MODULE QUẢN LÝ VÍ TIỀN & NGÂN HÀNG

## 1. Mục tiêu
Cung cấp giao diện chuyên biệt cho các tài khoản thanh khoản hàng ngày (Tiền mặt, Tài khoản ngân hàng, Ví điện tử) giúp người dùng nắm ngay tiền khả dụng và thao tác nạp/chi/chuyển/đối soát nhanh chóng.

## 2. Phạm vi
- Hiển thị nhóm ví: Tiền mặt (VD: Ví tiền mặt), Ngân hàng (Vietcombank, BIDV, MB Bank, Techcombank...), Ví điện tử (MoMo, ZaloPay...).
- Sắp xếp thứ tự hiển thị (`sort_order`), ghim ví mặc định, xem số dư khả dụng & số dư đã đối soát gần nhất.
- Biểu đồ biến động số dư từng ví, cảnh báo khi số dư dưới ngưỡng `low_balance_threshold_minor`.

## 3. Business rules
- Kế thừa toàn bộ quy tắc của `ACCOUNT_CONTEXT.md`.
- Chỉ hiển thị các `financial_accounts` có `account_type IN ('cash', 'bank', 'ewallet')` trong màn hình Ví Tiền hàng ngày (các tài khoản thẻ tín dụng, đầu tư, công nợ có màn hình chuyên sâu riêng).
- Số dư ví luôn là số dư thực từ `account_balance_projections` (khớp Ledger), không bao giờ hiển thị như "số dư ngân hàng real-time" mà ghi rõ "Số dư ghi nhận trên Money App".

## 4. Data model & Database relationships
- Sử dụng trực tiếp bảng `financial_accounts` và `account_balance_projections`.
- Lưu icon/logo ví tùy chỉnh (nếu có) tại `storage/app/public/wallets/`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: Dùng chung `/accounts` kèm bộ lọc `/accounts?group=wallets` hoặc `GET /wallets` alias tới `WalletController@index`.
- **Controllers**: `WalletController` (tái sử dụng `FinancialAccountController` Actions, tránh trùng lặp logic).
- **Actions**: `ReorderWalletsAction`, `CheckLowBalanceAction`.

## 6. Frontend components & Validation
- Components: `finance.account-balance-card`, `finance.account-selector` (dạng Bottom Sheet trên mobile), kéo thả sắp xếp `sort_order`.
- Validation: `ReorderWalletsRequest` (mảng IDs thuộc `user_id`), `low_balance_threshold_minor` >= 0.

## 7. Financial mappings & Công thức tính toán
- $\text{TotalWalletCash} = \sum \text{posted\_balance\_minor}$ của các ví thuộc nhóm `cash`, `bank`, `ewallet` đang `active`.
- Kích hoạt cảnh báo số dư thấp khi `posted_balance_minor < COALESCE(account.low_balance_threshold_minor, user_settings.low_balance_threshold_minor)`.

## 8. Module phụ thuộc
- `ACCOUNT`, `LEDGER`, `NOTIFICATION`, `RECONCILIATION`.

## 9. Edge cases & Test cases
- **Edge cases**: Ví tiền mặt chi vượt số dư hiện có khi `allow_negative = false` phải chặn và gợi ý kiểm tra lại giao dịch thu bị thiếu hoặc đối soát; ví bị ẩn (`archived`) không hiện trong `Quick Add` nhưng vẫn xem được lịch sử.
- **Test cases**: `TC-WAL-01` (tổng tiền ví khớp tổng `cash+bank+ewallet`), `TC-WAL-02` (chặn chi âm khi cấu hình cấm âm), `TC-WAL-03` (cảnh báo ngưỡng thấp khi số dư tụt dưới ngưỡng).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `FinancialAccountController`, `CreateFinancialAccountAction`, `UpdateFinancialAccountAction`, `ArchiveFinancialAccountAction`, `RestoreFinancialAccountAction`, số dư thực từ `account_balance_projections`, views `accounts/*` và `FinancialAccountTest`.
- **Chưa hoàn thành**: Không còn hạng mục cốt lõi.
- **Lỗi đã biết**: Chưa có.
