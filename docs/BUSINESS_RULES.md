# BUSINESS_RULES — QUY TẮC NGHIỆP VỤ TỔNG THỂ

---

## 1. Quy Tắc Tài Khoản & Ví Tiền

1. **BR-ACC-01 (Loại tài khoản)**: Hỗ trợ 10 nhóm tài khoản: `cash` (Tiền mặt), `bank` (Ngân hàng), `ewallet` (Ví điện tử), `saving` (Tiết kiệm), `investment` (Đầu tư), `credit_card` (Thẻ tín dụng), `receivable` (Khoản phải thu), `payable` (Khoản phải trả), `other_asset` (Tài sản khác), `custom` (Theo dõi tùy chỉnh).
2. **BR-ACC-02 (Số dư ban đầu)**: Mỗi tài khoản có `opening_balance_minor` và `opening_date`. Khi khởi tạo với số dư khác 0, hệ thống tự động tạo giao dịch `opening_balance` ghi nhận vào Ledger (đối ứng với `EQUITY_OPENING`). Không cho phép sửa trực tiếp `opening_balance_minor` sau khi tài khoản đã phát sinh giao dịch khác; muốn thay đổi phải tạo giao dịch `balance_adjustment` hoặc quy trình điều chỉnh số dư ban đầu có audit log.
3. **BR-ACC-03 (Đóng và lưu trữ tài khoản)**: Không được xóa vật lý tài khoản đã từng có giao dịch/bút toán. Chỉ cho phép `archive` hoặc `close`. Nếu tài khoản còn số dư khác 0, giao diện phải cảnh báo bắt buộc người dùng chuyển hết số dư hoặc xác nhận giữ nguyên số dư lịch sử trước khi đóng. Tài khoản đã đóng vẫn phải được tính vào báo cáo lịch sử theo đúng thời gian hoạt động.
4. **BR-ACC-04 (Phạm vi tính tổng)**:
   - `include_in_net_worth`: Tài khoản có tính vào Giá trị tài sản ròng hay không.
   - `include_in_available_cash`: Tài khoản có tính vào Tổng tiền khả dụng hay không (ví dụ tiền mặt, ngân hàng, ví điện tử = `true`; tài sản cố định, đầu tư dài hạn, hạn mức thẻ tín dụng = `false`).
5. **BR-ACC-05 (Số dư âm)**: Theo cài đặt `allow_negative_balance` (mặc định `false` cho tiền mặt/ví khả dụng nhưng cho phép cảnh báo hoặc cấu hình `true` theo từng ví nếu người dùng muốn ghi nhận chi trước nhập thu sau; luôn cho phép số dư âm bên Liability đối với thẻ tín dụng/khoản vay).

---

## 2. Quy Tắc Giao Dịch & Danh Mục

1. **BR-TRX-01 (Phân biệt 4 mốc thời gian)**:
   - `occurred_at`: Ngày giờ giao dịch thực tế phát sinh (theo `Asia/Ho_Chi_Minh`).
   - `effective_date`: Ngày lịch (`DATE`) dùng cho thống kê ngày/tuần/tháng/kỳ ngân sách.
   - `posted_at`: Thời điểm ghi sổ vào Ledger (UTC).
   - `due_date`: Hạn thanh toán (nếu gắn với hóa đơn/công nợ).
   - **Tuyệt đối không dùng `created_at` làm ngày thống kê báo cáo**.
2. **BR-TRX-02 (Trạng thái giao dịch vs Trạng thái đối soát)**:
   - Trạng thái ghi sổ (`status`): `draft` (Nháp), `pending` (Chờ xác nhận), `posted` (Đã ghi sổ), `voided` (Đã hủy).
   - Trạng thái đối soát (`reconciliation_status`): `unreconciled`, `cleared`, `reconciled`.
   - Giao dịch `draft` và `pending` **không** được tạo bút toán Ledger và **không** làm thay đổi số dư hiện tại.
3. **BR-TRX-03 (Không chuyển tiền cùng ví)**: Giao dịch `transfer` bắt buộc `source_account_id !== destination_account_id`.
4. **BR-TRX-04 (Phân tách giao dịch - Split Transaction)**: Tổng `amount_minor` của tất cả các dòng `transaction_splits` phải bằng chính xác 100% `amount_minor` của giao dịch cha. Khi thống kê theo danh mục, chỉ tính các dòng split, không cộng thêm giao dịch cha.
5. **BR-TRX-05 (Danh mục đa cấp)**: Không cho phép tạo vòng lặp danh mục cha-con (`A -> B -> A`). Không xóa vật lý danh mục đã gắn với giao dịch; hỗ trợ lưu trữ (`is_archived`) hoặc gộp danh mục (`merge`) kèm bản ghi mapping và audit log.
6. **BR-TRX-06 (Nhập nhanh an toàn)**: Không tự động ghi sổ khi người dùng chưa nhấn Lưu/Xác nhận. Mọi thao tác nhấn Lưu liên tiếp phải bị chặn bởi idempotency key và UI loading lock.

---

## 3. Quy Tắc Tài Chính Hàng Ngày (Daily Finance)

1. **BR-DAY-01 (4 trạng thái kiểm tra ngày)**:
   - `not_reviewed`: Chưa kiểm tra (mặc định của ngày mới).
   - `confirmed`: Đã xác nhận đã nhập đầy đủ giao dịch.
   - `no_activity`: Đã xác nhận ngày không phát sinh giao dịch.
   - `needs_review`: Cần kiểm tra lại (tự động chuyển sang trạng thái này nếu có giao dịch được thêm, sửa hoặc hủy trong ngày sau khi ngày đó đã ở trạng thái `confirmed` hoặc `no_activity`).
2. **BR-DAY-02 (Không suy diễn thiếu chi tiêu)**: Có ít nhất 1 giao dịch trong ngày KHÔNG đồng nghĩa với đã nhập đủ chi tiêu. Ngược lại, không có giao dịch nào KHÔNG đồng nghĩa với không tiêu tiền nếu chưa có xác nhận `no_activity`.
3. **BR-DAY-03 (Nhắc 22:00)**: Chỉ gửi email nhắc lúc 22:00 khi bật thông báo VÀ ngày hiện tại ở trạng thái `not_reviewed` hoặc `needs_review`, hoặc còn giao dịch `pending`, hoặc có khoản đến hạn chưa thanh toán trong ngày.

---

## 4. Quy Tắc Ngân Sách & Kế Hoạch Tài Chính

1. **BR-BUD-01 (Không phải tiền thật)**: Ngân sách chỉ là hạn mức kế hoạch. Việc tạo, điều chỉnh hoặc chuyển dư ngân sách (rollover) không bao giờ tạo bút toán Ledger và không làm thay đổi số dư ví.
2. **BR-BUD-02 (Phạm vi tính ngân sách)**: Chỉ các giao dịch chi phí hợp lệ (`expense`, `credit_purchase`, phí giao dịch `fee`) trừ đi hoàn tiền chi phí (`refund` gắn với giao dịch chi trong/liên quan kỳ) mới tính vào `spent_amount`. Không tính chuyển tiền nội bộ, tiết kiệm, cho vay, trả gốc nợ, thanh toán thẻ tín dụng.
3. **BR-BUD-03 (Ngân sách bằng 0)**: Khi `effective_limit_minor === 0`, tỷ lệ sử dụng trả về `null` (hiển thị "Không áp dụng" hoặc "Chưa đặt hạn mức"), tuyệt đối không chia cho 0.
4. **BR-BUD-04 (Chống gửi trùng cảnh báo)**: Mỗi ngưỡng (`50%`, `80%`, `100%`, `>100%`) chỉ kích hoạt cảnh báo một lần cho mỗi `budget_period_id` (lưu `budget_alert_logs` + outbox idempotency).
5. **BR-PLN-01 (Dời lịch kế hoạch)**: Cho phép chuyển các khoản dự kiến chưa thực hiện sang kỳ kế hoạch tiếp theo, nhưng **tuyệt đối không** tự động dời ngày phát sinh của giao dịch thực tế hay dời hạn thanh toán (`due_date`) của hóa đơn quá hạn.

---

## 5. Quy Tắc Hóa Đơn, Giao Dịch Định Kỳ, Công Nợ, Thẻ Tín Dụng & Trả Góp

1. **BR-BILL-01 (Hóa đơn)**: Quá hạn (`overdue`) là trạng thái suy ra động khi `today > due_date` và `remaining_amount_minor > 0` và `status` không phải `paid`/`cancelled`. Hỗ trợ thanh toán một phần nhiều lần và liên kết với giao dịch đã nhập thủ công trước đó (không sinh giao dịch trùng).
2. **BR-REC-01 (Định kỳ)**: Tách biệt `recurring_rules` (quy tắc) và `recurring_occurrences` (kỳ phát sinh thực tế có `UNIQUE(recurring_rule_id, scheduled_date)`). Mặc định sinh giao dịch `pending` chờ người dùng xác nhận; chỉ ghi sổ tự động nếu người dùng chủ động bật `auto_post` cho khoản cố định và phải đánh dấu cờ cần đối soát. Thay đổi rule không ảnh hưởng đến các giao dịch đã `posted` trong quá khứ.
3. **BR-DEBT-01 (Công nợ)**: Phân tách rõ `principal` (gốc), `interest` (lãi), `fee` (phí). Nhận vay không phải thu nhập; cho vay không phải chi phí; trả gốc không phải chi phí; thu hồi gốc không phải thu nhập. Chỉ tiền lãi và phí phát sinh thực tế mới vào thu nhập/chi phí. Chặn trả vượt dư nợ gốc còn lại trừ khi người dùng xác nhận rõ phần vượt là lãi/phí hoặc ghi nhận khoản trả dư riêng.
4. **BR-CC-01 (Thẻ tín dụng)**: Hạn mức thẻ tín dụng không phải tài sản. Chi phí phát sinh tại thời điểm quẹt thẻ (`credit_purchase`), không phát sinh lại khi thanh toán sao kê (`credit_payment`). Cho phép nhập số liệu sao kê thực tế từ ngân hàng để đối soát thay vì áp một công thức tính lãi phạt cứng cho mọi ngân hàng.
5. **BR-INS-01 (Trả góp)**: Phân biệt mua tài sản dài hạn vs chi phí tiêu dùng. Nếu ghi nhận toàn bộ chi phí mua hàng ngay lúc mua bằng dư nợ trả góp, các kỳ trả góp sau chỉ trừ gốc nợ (không tính lại chi phí gốc), chỉ phần lãi/phí trả góp tính vào chi phí tài chính. Cho phép nhập lịch trả góp thực tế từ tổ chức tín dụng thay cho lịch tính ước tính.

---

## 6. Quy Tắc Tiết Kiệm, Tài Sản & Đối Soát

1. **BR-SAV-01 (Quỹ thực vs Quỹ ảo)**:
   - Quỹ thực (`linked_account_based`): Gắn với `financial_account` loại `saving`; chuyển tiền vào là giao dịch `saving_transfer` trong Ledger.
   - Quỹ ảo (`virtual_allocation`): Phân bổ logic từ số dư khả dụng của một hoặc nhiều ví hiện có. Tổng phân bổ ảo trên một ví không được vượt quá số dư khả dụng của ví đó nếu không được người dùng cho phép rõ ràng.
2. **BR-ASS-01 (Tài sản & Đầu tư)**: Không tự động coi biến động tăng giá thị trường (lợi nhuận chưa thực hiện) là dòng tiền vào. Lịch sử giá trị tài sản ròng phải truy vấn theo bảng `asset_valuations` / `balance_snapshots` theo ngày lịch sử, không lấy giá hôm nay áp cho quá khứ. Không tính trùng một tài sản ở cả `financial_accounts (investment)` và `assets`.
3. **BR-REC-02 (Đối soát)**: Không bao giờ ghi đè trực tiếp số dư hệ thống bằng số dư thực tế. Nếu có chênh lệch, ưu tiên tìm giao dịch thiếu/trùng/sai để nhập hoặc đảo-sửa đúng nghiệp vụ; chỉ dùng `balance_adjustment` có ghi rõ lý do khi không thể xác định nguyên nhân.
4. **BR-LOCK-01 (Khóa kỳ tài chính)**: Khi một kỳ (`financial_period_locks`) đã khóa, mọi thao tác thêm/sửa/đảo giao dịch có `effective_date` nằm trong kỳ đó bị chặn. Muốn sửa phải mở khóa kỳ (yêu cầu xác thực lại + ghi audit log bắt buộc lý do) hoặc ghi bút toán điều chỉnh ở kỳ đang mở.
