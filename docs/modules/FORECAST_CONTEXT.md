# FORECAST_CONTEXT — MODULE DỰ BÁO DÒNG TIỀN TƯƠNG LAI

## 1. Mục tiêu
Giúp người dùng nhìn thấy trước biến động số dư trong 7, 30, 60, 90 ngày, 6 tháng và 12 tháng tới để phát hiện sớm nguy cơ thiếu hụt tiền mặt trước khi đến hạn thanh toán hóa đơn/nợ.

## 2. Phạm vi
- Nguồn dữ liệu dự báo: Số dư khả dụng hiện tại + Giao dịch `pending` + Hóa đơn chưa trả (`bills`) + Lịch trả nợ (`debt_schedules`) + Lịch trả góp (`installment_schedules`) + Quy tắc định kỳ (`recurring_rules`) + Mục tiêu tiết kiệm định kỳ + Kế hoạch chi tiêu (`financial_plan_items`).
- Hỗ trợ 4 kịch bản: Cơ sở (`base`), Thu nhập thấp (`low_income`), Chi tiêu cao (`high_expense`), Tùy chỉnh (`custom`).
- Cảnh báo dòng tiền dự kiến âm hoặc không đủ trả khoản đến hạn sắp tới.

## 3. Business rules
- **Chống đếm trùng tuyệt đối**: Mỗi nghĩa vụ tài chính chỉ xuất hiện 1 lần trong luồng dự báo (theo quy tắc khử trùng ưu tiên: Giao dịch `pending` đã sinh -> Hóa đơn/Lịch nợ cụ thể -> Rule định kỳ tương lai chưa sinh -> Kế hoạch chung).
- Khoản thu dự kiến **không** được cộng vào số dư thực tế hiện tại.
- Giao diện và biểu đồ dự báo bắt buộc dùng nét đứt, màu phân biệt (đổi sang đỏ tại điểm `< 0`) và hiển thị nhãn rõ ràng: *"Đây là số liệu dự báo ước tính, không phải số liệu chắc chắn"*.
- Không tự động chuyển tiền hoặc vay tiền giả để xử lý điểm âm.

## 4. Data model & Database relationships
- Không làm thay đổi bảng Ledger; đọc tổng hợp từ `account_balance_projections` và các bảng kế hoạch/nghĩa vụ.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /forecast` (`forecast.index`).
- **Controllers**: `ForecastController`.
- **Services**: `CashFlowForecastService`, `ForecastDeduplicationService`, `ForecastScenarioSimulator`.
- **Command**: `moneyapp:check-cash-flow-forecast`.

## 6. Frontend components & Validation
- Views: Biểu đồ đường nét đứt theo ngày (tương tự mockup mục 9: highlight điểm âm màu đỏ `-1 triệu` trước ngày `Nhận lương`), hộp cảnh báo `Nguy cơ thiếu hụt dòng tiền`, danh sách các khoản dự kiến theo thời gian.
- Validation: `horizon_days` thuộc `[7, 30, 60, 90, 180, 365]`.

## 7. Financial mappings & Công thức tính toán
- $\text{ForecastBalance}(t) = \text{ForecastBalance}(t-1) + \text{ExpectedInflow}(t) - \text{ExpectedOutflow}(t)$, với $t=0$ là `AvailableCash` hiện tại.

## 8. Module phụ thuộc
- `CASH_FLOW`, `BILL`, `RECURRING`, `DEBT`, `INSTALLMENT`, `FINANCIAL_PLAN`, `SAVING`, `NOTIFICATION`.

## 9. Edge cases & Test cases
- **Edge cases**: Một hóa đơn tiền nhà vừa có trong `recurring_rules`, vừa đã sinh `bill`, vừa nằm trong `financial_plan_items` (chỉ được tính 1 lần duy nhất!); hóa đơn đã quá hạn trong quá khứ vẫn còn chưa thanh toán (gom vào ngay ngày hiện tại/cảnh báo khẩn cấp, không bỏ quên).
- **Test cases**: `TC-FRC-01` (khử trùng 3 nguồn cùng 1 hóa đơn tiền nhà), `TC-FRC-02` (số dư hiện tại 8M, chi 2M + 4M -> âm 1M trước lương +16M -> cảnh báo thiếu hụt), `TC-FRC-03` (thu dự kiến không làm tăng số dư thực).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `ForecastService::forecast()` (7–365 ngày, 3 kịch bản bằng `bcmath`, chống đếm trùng nguồn nghĩa vụ, cảnh báo âm số dư), `ForecastController`, `forecast/index.blade.php` và `CashFlowForecastAndReportsTest`.
- **Chưa hoàn thành**: Cảnh báo dòng tiền tự động qua Outbox/Email (Phase 10).
- **Lỗi đã biết**: Chưa có.
