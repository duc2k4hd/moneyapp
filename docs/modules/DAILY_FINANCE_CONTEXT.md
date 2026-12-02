# DAILY_FINANCE_CONTEXT — MODULE QUẢN LÝ TÀI CHÍNH HÀNG NGÀY

## 1. Mục tiêu
Giúp người dùng theo dõi tài chính chi tiết theo từng ngày lịch, phân biệt rạch ròi giữa **ngày thực sự không tiêu tiền** với **ngày quên nhập chi tiêu**, và cung cấp quy trình tổng kết ngày rõ ràng.

## 2. Phạm vi
- Màn hình từng ngày (`/daily/{date}`): số dư đầu ngày, tổng thu, tổng chi, dòng tiền vào/ra, chuyển nội bộ, danh sách giao dịch trong ngày, ngân sách ngày, khoản phải thanh toán trong ngày, giao dịch `pending`, ghi chú tài chính.
- Thao tác: chuyển ngày trước/sau, chọn ngày, thêm giao dịch đúng ngày đang xem, xác nhận đã nhập đủ (`confirmed`), xác nhận không phát sinh (`no_activity`), mở lại ngày (`reopen`).

## 3. Business rules
- 4 trạng thái trong `DailyReviewStatus`: `not_reviewed` (Chưa kiểm tra), `confirmed` (Đã xác nhận), `no_activity` (Không phát sinh giao dịch), `needs_review` (Cần kiểm tra lại).
- Không bao giờ tự đánh dấu `confirmed` chỉ vì trong ngày đã có >= 1 giao dịch.
- Nếu người dùng thêm, sửa hoặc hủy giao dịch thuộc `effective_date = D` sau khi ngày `D` đã ở trạng thái `confirmed` hoặc `no_activity`, hệ thống tự động chuyển trạng thái ngày `D` sang `needs_review`.
- Không tự động đổi `effective_date` của giao dịch chỉ vì đồng hồ bước sang `00:00` ngày mới.
- Múi giờ ranh giới ngày bắt buộc là `Asia/Ho_Chi_Minh`.

## 4. Data model & Database relationships
- `daily_finance_reviews`: `UNIQUE(user_id, review_date)`, `status`, `notes`, `confirmed_at`, `reopened_at`.
- Truy vấn giao dịch trong ngày theo `transactions.effective_date = review_date`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `daily.show`, `daily.confirm`, `daily.reopen`.
- **Controllers**: `DailyFinanceController`.
- **Services**: `DailyFinanceSummaryService`.
- **Actions**: `ConfirmDailyReviewAction`, `ReopenDailyReviewAction`, `MarkDailyNeedsReviewAction`.
- **Listeners**: `MarkDayNeedsReviewOnTransactionChange` lắng nghe `TransactionPosted`, `TransactionReversed`.

## 6. Frontend components & Validation
- Views: `daily/show.blade.php` với thanh chuyển ngày `← Hôm qua | Hôm nay | Ngày mai →`, badge 4 trạng thái, 2 nút xác nhận nổi bật, ghi chú ngày.
- Validation: `review_date` định dạng `Y-m-d`, không cho xác nhận `no_activity` nếu trong ngày đang có giao dịch `posted` (phải chọn `confirmed`).

## 7. Financial mappings & Công thức tính toán
- Số dư đầu ngày $D$ = tổng số dư khả dụng tại cuối ngày $D - 1$.
- Số dư cuối ngày $D$ = Số dư đầu ngày $D$ + Dòng tiền ròng ngày $D$.
- Ngân sách ngày tham khảo = Ngân sách tháng còn lại / Số ngày còn lại trong tháng (chỉ mang tính tham khảo).

## 8. Module phụ thuộc
- `TRANSACTION`, `LEDGER`, `BUDGET`, `BILL`, `NOTIFICATION` (nhắc 22:00 đọc trạng thái từ đây).

## 9. Edge cases & Test cases
- **Edge cases**: Xác nhận `no_activity` cho ngày hôm nay rồi buổi tối phát sinh thêm 1 giao dịch -> trạng thái tự chuyển `needs_review`; sửa giao dịch đổi ngày từ `01/12` sang `02/12` -> cả 2 ngày đều cập nhật `needs_review` nếu trước đó đã `confirmed`.
- **Test cases**: `TC-DAY-01` (chuyển sang `needs_review` khi có biến động sau xác nhận), `TC-DAY-02` (chặn xác nhận `no_activity` khi đã có giao dịch), `TC-DAY-03` (ranh giới 23:59 / 00:00 `Asia/Ho_Chi_Minh`).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `DailyReviewStatus`, migration & model `DailyFinanceReview`, `DailyFinanceService` (tích hợp hook tự động `needs_review` trong Create/Update/Void Transaction), `DailyFinanceController`, `CalendarController`, views `daily/show` & `calendar/index`, và `DailyFinanceAndCalendarTest`.
- **Chưa hoàn thành**: Tích hợp hiển thị hóa đơn/khoản định kỳ đến hạn trong ngày (Phase 6) và nhắc nhập chi tiêu lúc 22:00 (Phase 10).
- **Lỗi đã biết**: Chưa có.
