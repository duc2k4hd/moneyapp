# SAVING_CONTEXT — MODULE QUỸ TIẾT KIỆM

## 1. Mục tiêu
Giúp người dùng tích lũy tiền cho các quỹ tài chính cá nhân (Quỹ dự phòng, Mua xe, Mua nhà, Du lịch...) theo hai mô hình **Quỹ tài khoản thực tế** và **Quỹ phân bổ ảo**, mà không làm sai lệch báo cáo chi tiêu hay tổng tài sản.

## 2. Phạm vi
- Tạo, sửa, tạm dừng, đóng góp, rút tiền, chuyển tiền giữa các quỹ.
- Hỗ trợ 2 loại quỹ:
  1. `linked_account`: Gắn với một `financial_account` loại `saving` thực tế (VD: Sổ tiết kiệm ngân hàng).
  2. `virtual_allocation`: Quỹ ảo phân bổ logic từ số dư của một ví hiện có (VD: trích 10tr trong 35tr ở Vietcombank vào Quỹ Dự Phòng).

## 3. Business rules
- Chuyển tiền vào quỹ tiết kiệm thực (`saving_transfer`) **không** phải là Chi phí; rút từ quỹ tiết kiệm về ví thanh toán **không** phải là Thu nhập.
- Tiền lãi tiết kiệm thực nhận được từ ngân hàng phải ghi nhận thành một giao dịch `income` riêng (danh mục Tiền Lãi).
- Đối với **Quỹ ảo**:
  - Chỉ là phân bổ nhãn logic trên tiền đã có, **không** tạo bút toán Ledger, **không** cộng thêm vào Tổng Tài Sản.
  - Tổng số tiền phân bổ của tất cả các quỹ ảo trên cùng một ví nguồn không được vượt quá `posted_balance_minor` của ví nguồn (trừ khi người dùng xác nhận cảnh báo thiếu tiền phân bổ).

## 4. Data model & Database relationships
- `savings_goals` (`fund_type`: `linked_account|virtual_allocation`, `linked_account_id`).
- `savings_allocations` (gắn `savings_goal_id` + `financial_account_id` với số tiền phân bổ ảo).
- `savings_contributions` (lịch sử nạp/rút quỹ gắn `transaction_id` nếu là quỹ thực).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `savings.*`, `savings.contribute`, `savings.withdraw`, `savings.transfer`.
- **Controllers**: `SavingController`.
- **Services**: `VirtualAllocationGuardService` (tính số dư chưa phân bổ còn lại trên từng ví).
- **Actions**: `ContributeToSavingAction`, `WithdrawFromSavingAction`, `TransferBetweenSavingsAction`.

## 6. Frontend components & Validation
- Views: Danh sách quỹ tiết kiệm hiển thị thanh tiến độ, phân biệt huy hiệu `"Tài khoản thực"` vs `"Phân bổ ảo"`, hiển thị phần "Số dư tự do chưa phân bổ" của từng ví.
- Validation: `amount_minor > 0`, kiểm tra số dư khả dụng chưa phân bổ khi nạp quỹ ảo.

## 7. Financial mappings & Công thức tính toán
- Quỹ thực nạp tiền: `Debit` Saving Account (`Asset`) / `Credit` Source Wallet (`Asset`).
- Số dư tự do của ví $W$ = $\text{Balance}(W) - \sum \text{VirtualAllocations}(W)$.

## 8. Module phụ thuộc
- `ACCOUNT`, `LEDGER`, `TRANSACTION`, `GOAL`, `CASH_FLOW`.

## 9. Edge cases & Test cases
- **Edge cases**: Số dư ví nguồn giảm xuống thấp hơn tổng tiền đã phân bổ vào các quỹ ảo sau một khoản chi bất ngờ (hiển thị cảnh báo `"Phân bổ ảo vượt số dư hiện có của ví"` nhưng không phá hỏng Ledger); đóng quỹ ảo trả phần phân bổ về tự do.
- **Test cases**: `TC-SAV-01` (nạp 5M vào sổ tiết kiệm không làm tăng Chi phí), `TC-SAV-02` (tạo quỹ ảo 10M trên ví 20M -> Tổng tài sản vẫn là 20M, không thành 30M), `TC-SAV-03` (tiền lãi tiết kiệm ghi nhận vào `income`).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration `2026_12_02_000014` (`savings_goals`, `savings_allocations`, `savings_contributions`), Models, `SavingsService` (quỹ thực `saving_transfer` vs quỹ ảo `virtual_allocation`), `SavingController`, `savings/index.blade.php`, và `SavingsAssetsAndNetWorthTest`.
- **Chưa hoàn thành**: Nhắc nhở góp quỹ định kỳ tự động (Phase 10).
- **Lỗi đã biết**: Chưa có.
