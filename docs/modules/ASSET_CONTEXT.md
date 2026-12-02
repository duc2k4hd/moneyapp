# ASSET_CONTEXT — MODULE QUẢN LÝ TÀI SẢN & GIÁ TRỊ TÀI SẢN RÒNG

## 1. Mục tiêu
Theo dõi toàn bộ tài sản cá nhân (vàng, bất động sản, phương tiện, thiết bị giá trị, tiền gửi...) và tổng hợp chính xác **Giá trị tài sản ròng (Net Worth)** theo lịch sử thời gian thực.

## 2. Phạm vi
- Quản lý danh mục tài sản phi tiền tệ và tài sản vật chất (`assets`).
- Cập nhật định giá thị trường theo ngày (`asset_valuations`) với nguồn định giá thủ công (hoặc nguồn được cấp phép rõ ràng, không tạo giá giả).
- Mua tài sản, bán tài sản (ghi nhận lãi/lỗ thực hiện), đính kèm chứng từ sở hữu (`attachments`).
- Màn hình Giá trị tài sản ròng (`/net-worth`): tách biệt Tài sản thanh khoản, Tài sản dài hạn, Tiết kiệm, Phải thu, Nợ ngắn hạn, Nợ dài hạn và biểu đồ biến động lịch sử.

## 3. Business rules
- Biến động định giá thị trường (lợi nhuận chưa thực hiện) **tuyệt đối không** tính là Dòng tiền vào hay Thu nhập chịu chi tiêu.
- Lịch sử Net Worth tại ngày quá khứ $D$ bắt buộc lấy giá trị định giá gần nhất có `valued_at <= D`, tuyệt đối không lấy giá thị trường hôm nay áp ngược cho quá khứ.
- Chống đếm trùng: Nếu tài sản gắn với một `financial_account` (VD: tài khoản đầu tư đã có số dư trong Ledger), không cộng lặp 2 lần vào Tổng tài sản.
- Không trừ nợ 2 lần nếu dư nợ vay mua tài sản đã nằm trong tài khoản `Liability`.

## 4. Data model & Database relationships
- `assets` `1-N` `asset_valuations` (`valued_at`, `value_minor`), `1-N` `asset_transactions`.
- `balance_snapshots` lưu ảnh chụp tổng hợp theo ngày phục vụ biểu đồ Net Worth tốc độ cao.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `assets.*`, `assets.valuations.store`, `net-worth.index`.
- **Controllers**: `AssetController`, `NetWorthController`.
- **Services**: `NetWorthCalculationService`, `AssetValuationService`.
- **Actions**: `PurchaseAssetAction`, `SellAssetAction`, `RecordAssetValuationAction`.

## 6. Frontend components & Validation
- Views: Danh sách tài sản (Giá vốn / Giá trị hiện tại / Lãi-Lỗ chưa thực hiện), biểu đồ Net Worth theo thời gian.
- Validation: `value_minor >= 0`, `valued_at <= today`.

## 7. Financial mappings & Công thức tính toán
- $\text{UnrealizedPnL} = \text{CurrentValue} - \text{CostBasis}$
- $\text{NetWorth}(D) = \text{TotalAssets}(D) - \text{TotalLiabilities}(D)$ (chi tiết tại [REPORT_FORMULAS.md](../REPORT_FORMULAS.md)).

## 8. Module phụ thuộc
- `LEDGER`, `ACCOUNT`, `DEBT`, `INVESTMENT`, `ATTACHMENT`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Mua xe 50tr (trả trước 20tr tiền mặt + vay trả góp 30tr) -> Net Worth ngay lúc mua vẫn giữ nguyên nếu định giá bằng giá mua (Tài sản +50tr, Tiền -20tr, Nợ +30tr -> Ròng +0); cập nhật giá vàng hôm nay không làm thay đổi Net Worth tháng trước.
- **Test cases**: `TC-ASS-01` (cập nhật giá hôm nay không sửa Net Worth tháng trước), `TC-ASS-02` (không đếm trùng tài sản gắn tài khoản), `TC-ASS-03` (tính chính xác Net Worth mục 51 = 41.250.000đ).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration `2026_12_02_000014` (`assets`, `asset_transactions`, `asset_valuations`, `balance_snapshots`), `AssetAndNetWorthService` (định giá theo ngày, Net Worth lịch sử chống đếm trùng), `AssetController`, `NetWorthController`, views `assets/index.blade.php`, `net_worth/index.blade.php`, và `SavingsAssetsAndNetWorthTest`.
- **Chưa hoàn thành**: Biểu đồ xu hướng Net Worth tích hợp trong Báo cáo Phase 9.
- **Lỗi đã biết**: Chưa có.
