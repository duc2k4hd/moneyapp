# INVESTMENT_CONTEXT — MODULE QUẢN LÝ ĐẦU TƯ

## 1. Mục tiêu
Theo dõi danh mục đầu tư (cổ phiếu, chứng chỉ quỹ, vàng đầu tư, trái phiếu...), giá vốn bình quân gia quyền, cổ tức/tiền lãi thực nhận và tách bạch Lợi nhuận đã thực hiện với Lợi nhuận chưa thực hiện.

## 2. Phạm vi
- Quản lý tài khoản đầu tư (`financial_accounts` loại `investment`) và các mã nắm giữ (`investment_holdings`).
- Ghi nhận mua (`investment_purchase`), bán (`investment_sale`), cổ tức/trái tức (`income`), phí giao dịch/thuế bán (`expense`).
- Tính giá vốn bình quân gia quyền (`Weighted Average Cost`) thống nhất trước khi triển khai.

## 3. Business rules
- Phương pháp tính giá vốn chính thức: **Bình quân gia quyền (Weighted Average Cost)** bằng `bcmath`.
- Mua đầu tư: Giảm tiền ví thanh toán / tăng giá trị ghi sổ tài khoản đầu tư (hoặc holding); phần phí mua tính vào Chi phí phí giao dịch (hoặc cộng vào giá vốn theo cấu hình rõ ràng — thống nhất chọn **ghi nhận phí giao dịch vào `EXPENSE_BANK_FEE`** để giá vốn và sổ Ledger minh bạch).
- Bán đầu tư: Tiền thu về vào ví; giảm giá vốn tương ứng số lượng bán; chênh lệch giữa tiền bán và giá vốn ghi vào `INCOME_INVESTMENT_GAIN` (nếu lãi) hoặc `EXPENSE_INVESTMENT_LOSS` (nếu lỗ).
- Cổ tức tiền mặt nhận vào ví là một giao dịch `income` riêng (danh mục Cổ tức).
- Không tự tạo giá thị trường giả; mặc định người dùng cập nhật giá thị trường thủ công.

## 4. Data model & Database relationships
- `investment_holdings` (`user_id`, `financial_account_id`, `symbol`, `asset_class`, `quantity` `DECIMAL(20,6)`, `avg_cost_minor`, `total_cost_minor`, `market_price_minor`, `last_priced_at`).
- `investment_transactions` (`holding_id`, `transaction_id`, `action_type`: `buy|sell|dividend|fee`, `quantity`, `unit_price_minor`, `fee_minor`, `realized_pnl_minor`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /investments` (`investments.index`), `POST /investments/buy`, `POST /investments/sell`, `POST /investments/dividend`.
- **Controllers**: `InvestmentController`.
- **Services**: `WeightedAverageCostCalculator`.
- **Actions**: `BuyInvestmentAction`, `SellInvestmentAction`, `RecordDividendAction`.

## 6. Frontend components & Validation
- Views: Bảng danh mục nắm giữ (`Mã | Số lượng | Giá vốn TB | Giá thị trường | Giá trị | Lãi/Lỗ chưa thực hiện | Lãi/Lỗ đã thực hiện`).
- Validation: Số lượng bán `<= quantity` đang nắm giữ.

## 7. Financial mappings & Công thức tính toán
- $\text{NewAvgCost} = \frac{\text{OldTotalCost} + \text{BuyAmount}}{\text{OldQty} + \text{BuyQty}}$
- $\text{RealizedPnL} = (\text{SellQty} \times \text{SellPrice}) - (\text{SellQty} \times \text{AvgCost})$.

## 8. Module phụ thuộc
- `ACCOUNT`, `LEDGER`, `TRANSACTION`, `ASSET`, `NET_WORTH`, `CASH_FLOW`.

## 9. Edge cases & Test cases
- **Edge cases**: Mua 2 lần ở 2 mức giá khác nhau rồi bán một nửa; bán toàn bộ (`quantity` về 0) -> `total_cost_minor` phải về đúng `0`; bán lỗ ghi đúng bên Debit `EXPENSE_INVESTMENT_LOSS` để Ledger cân bằng.
- **Test cases**: `TC-INV-01` (mua 100cp giá 20k + 100cp giá 30k -> giá vốn TB 25k, bán 100cp giá 28k -> lãi thực hiện +300k), `TC-INV-02` (bán lỗ cân bằng Ledger), `TC-INV-03` (cổ tức tính vào Income).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `investment_holdings`, `investment_transactions`, `InvestmentService` (Weighted Average Cost bằng `bcmath`, mua/bán/cổ tức cân bằng Ledger), UI trong `assets/index.blade.php`, và tests.
- **Chưa hoàn thành**: Báo cáo hiệu suất danh mục theo kỳ (Phase 9).
- **Lỗi đã biết**: Chưa có.
