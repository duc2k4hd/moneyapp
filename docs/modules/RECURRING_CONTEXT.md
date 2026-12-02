# RECURRING_CONTEXT — MODULE GIAO DỊCH ĐỊNH KỲ

## 1. Mục tiêu
Tự động hóa việc theo dõi và nhắc nhở các giao dịch lặp lại theo chu kỳ (lương, tiền thuê nhà, điện, nước, internet, subscription, đóng góp tiết kiệm, trả nợ) mà vẫn giữ quyền kiểm soát xác nhận giao dịch thực tế cho người dùng.

## 2. Phạm vi
- Hỗ trợ chu kỳ: hàng ngày, tuần, tháng, quý, năm, mỗi X ngày/tuần/tháng, ngày cuối tháng (`is_end_of_month`), ngày cụ thể trong tháng.
- Tách biệt Quy tắc (`recurring_rules`) và Kỳ phát sinh (`recurring_occurrences`).
- Tạm dừng (`paused`), tiếp tục (`active`), sửa chỉ kỳ hiện tại, sửa kỳ hiện tại và các kỳ sau, kết thúc chuỗi.

## 3. Business rules
- `recurring_occurrences` có `UNIQUE(recurring_rule_id, scheduled_date)` ngăn tuyệt đối việc scheduler chạy lại sau downtime tạo trùng kỳ phát sinh.
- Mặc định tạo giao dịch trạng thái `pending` (chờ người dùng xác nhận đã thực sự nhận lương hoặc đã thanh toán) hoặc tạo `bill` đến hạn.
- Chỉ tự động `posted` nếu người dùng chủ động bật `auto_post = true` cho khoản cố định và phải gắn cờ `needs_reconciliation` kèm thông báo cảnh báo rằng đây là ghi nhận tự động chưa xác minh ngân hàng.
- Xử lý chính xác ngày 29/30/31 ở các tháng ngắn hơn (28/29 ngày) và năm nhuận (VD: ngày 31 hàng tháng trên tháng 2 tự điều chỉnh về ngày 28 hoặc 29 theo quy tắc cuối tháng).
- Thay đổi số tiền/ngày trên `recurring_rule` **không** được sửa các giao dịch đã `posted` trong quá khứ.

## 4. Data model & Database relationships
- `recurring_rules` `1-N` `recurring_occurrences`.
- `recurring_occurrences` `1-1` `transactions` (nullable) và/hoặc `bills` (nullable).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `recurring.*`, `recurring.confirm`, `recurring.skip`.
- **Controllers**: `RecurringRuleController`.
- **Services**: `RecurrenceDateCalculator` (xử lý lịch tháng 28/29/30/31 và năm nhuận theo `Asia/Ho_Chi_Minh`).
- **Actions**: `GenerateRecurringOccurrencesAction`, `ConfirmRecurringOccurrenceAction`, `UpdateRecurringRuleSeriesAction`.
- **Command**: `moneyapp:generate-recurring-occurrences` (chạy 00:00 mỗi ngày + reconciliation bù nếu downtime).

## 6. Frontend components & Validation
- Views: Danh sách quy tắc định kỳ, danh sách kỳ sắp tới/chờ xác nhận, nút "Xác nhận đã thu/chi" hoặc "Bỏ qua kỳ này".
- Validation: `day_of_month` 1..31, `interval_value >= 1`, `end_date >= start_date`.

## 7. Financial mappings & Công thức tính toán
- Khi xác nhận kỳ phát sinh, tạo `Transaction` tương ứng với `transaction_type` của rule qua `CreateTransactionAction`.

## 8. Module phụ thuộc
- `TRANSACTION`, `BILL`, `FORECAST`, `NOTIFICATION`, `CALENDAR`.

## 9. Edge cases & Test cases
- **Edge cases**: Rule ngày 31/01 sang tháng 02 năm nhuận (29/02) và năm thường (28/02) rồi quay lại 31/03 (không bị kẹt ở ngày 28!); server tắt 5 ngày rồi bật lại chạy cron bù chỉ sinh đúng mỗi ngày 1 occurrence; tăng giá dịch vụ subscription từ 99k -> 149k không làm đổi lịch sử tháng cũ.
- **Test cases**: `TC-REC-01` (chu kỳ ngày 31 qua tháng 2 nhuận/thường rồi về tháng 3), `TC-REC-02` (idempotent khi chạy `generate-recurring-occurrences` 2 lần liên tiếp), `TC-REC-03` (sửa rule không sửa giao dịch đã posted).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Enums, migration & models (`RecurringRule`, `RecurringOccurrence`), `RecurrenceDateCalculator`, `RecurringEngineService`, `GenerateRecurringOccurrencesCommand`, `RecurringRuleController`, view `recurring/index`, và `BillsAndRecurringTest`.
- **Chưa hoàn thành**: Chỉnh sửa chuỗi tương lai tách rule mới và đăng ký lịch cron chạy tự động trong `routes/console.php` (sẽ gom đăng ký toàn bộ scheduler ở Phase 10).
- **Lỗi đã biết**: Chưa có.
