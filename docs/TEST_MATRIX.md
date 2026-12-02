# TEST_MATRIX — MA TRẬN KIỂM THỬ & NGHIỆM THU TÀI CHÍNH

---

## 1. Ma Trận Ca Kiểm Thử Trọng Yếu

| Nhóm | Mã Test Case | Kịch bản kiểm thử | Kết quả mong đợi | Loại Test |
| :--- | :--- | :--- | :--- | :--- |
| **Ledger** | TC-LED-01 | Tạo bút toán có Debit != Credit | Ném `UnbalancedJournalException`, không ghi DB | Unit/Feature |
| **Ledger** | TC-LED-02 | Hủy giao dịch đã `posted` | Tạo `JournalEntry` đảo, `transaction_reversals` ghi log, projection về đúng số dư trước đó | Feature |
| **Ledger** | TC-LED-03 | Sửa giao dịch đã `posted` | Tạo bút toán đảo cũ + bút toán mới; nhật ký gốc không bị UPDATE/DELETE | Feature |
| **Ledger** | TC-LED-04 | Lỗi DB sau khi ghi `journal_entries` nhưng trước khi cập nhật projection | Toàn bộ transaction rollback, không có bút toán mồ côi | Integration |
| **Ledger** | TC-LED-05 | Chuyển tiền đồng thời A->B và B->A cùng lúc | Khóa theo thứ tự ID tăng dần, không deadlock, tổng tiền A+B bất biến | Integration (MySQL) |
| **Idempotency** | TC-IDM-01 | Gửi 2 request tạo giao dịch cùng `idempotency_key` | Chỉ tạo đúng 1 giao dịch & 1 bút toán; request 2 nhận kết quả cũ | Feature/Integration |
| **Concurrency** | TC-CON-01 | 2 tab cùng sửa 1 giao dịch (cùng `version`) | Tab 1 thành công (`version` tăng), Tab 2 bị từ chối `StaleObjectException` | Integration |
| **Transaction** | TC-TRX-01 | Tạo giao dịch `draft` và `pending` | Không tạo `journal_entry`, số dư ví giữ nguyên | Feature |
| **Transaction** | TC-TRX-02 | Split Transaction 500k (300k + 150k + 50k) | Ví giảm 500k đúng 1 lần; báo cáo danh mục tách đúng 300k/150k/50k | Feature |
| **Transaction** | TC-TRX-03 | Split có tổng khác giao dịch cha | Validation thất bại, rollback | Feature |
| **Timezone** | TC-TIM-01 | Giao dịch lúc `23:59:00+07:00` và `00:01:00+07:00` | `effective_date` phân tách đúng 2 ngày theo `Asia/Ho_Chi_Minh` | Unit/Feature |
| **Debt** | TC-DEB-01 | Vay 10tr, trả gốc 2tr + lãi 200k | Thu nhập = 0, Chi phí = 200k, Dư nợ = 8tr | Feature |
| **Debt** | TC-DEB-02 | Trả gốc vượt dư nợ còn lại | Từ chối trừ phi xử lý phần vượt hợp lệ | Feature |
| **Credit Card** | TC-CC-01 | Mua 500k bằng thẻ, sau đó trả thẻ 500k từ ngân hàng | Chi phí tổng = 500k (không thành 1tr), dư nợ thẻ về 0 | Feature |
| **Credit Card** | TC-CC-02 | Tính Tổng tiền khả dụng khi thẻ còn hạn mức 20tr | Hạn mức thẻ không cộng vào Tiền khả dụng / Tổng tài sản | Feature |
| **Budget** | TC-BUD-01 | Ngân sách hạn mức 0đ | Tỷ lệ trả về `null` (không lỗi division by zero) | Unit/Feature |
| **Budget** | TC-BUD-02 | Chạm ngưỡng 80% qua 2 giao dịch liên tiếp | Chỉ gửi đúng 1 cảnh báo ngưỡng 80% trong kỳ đó | Feature |
| **Daily** | TC-DAY-01 | Xác nhận ngày `no_activity`, sau đó thêm 1 khoản chi | Trạng thái ngày tự chuyển thành `needs_review` | Feature |
| **Security** | TC-SEC-01 | Truy cập `/media/protected/{id}` khi chưa đăng nhập | Trả HTTP 401/302 về login, không lộ file | Feature/Security |
| **Security** | TC-SEC-02 | Upload file `.svg` chứa XSS hoặc `.php` giả đuôi `.jpg` | Bị từ chối bởi kiểm tra MIME magic bytes | Feature/Security |
| **Security** | TC-SEC-03 | Export CSV chứa `=CMD(...)` | Chuỗi được escape/prefix an toàn chống formula injection | Unit/Feature |
| **Import** | TC-IMP-01 | Import 2 file cùng chứa 1 `external_id` | Bỏ qua bản trùng, báo cáo rõ dòng trùng | Feature |
| **Import** | TC-IMP-02 | Ghép dòng chuyển tiền đi & đến từ 2 sao kê | Tạo đúng 1 giao dịch `transfer`, không tạo thu/chi giả | Feature |

---

## 2. Kịch Bản Nghiệm Thu Tài Chính Bắt Buộc (Section 51) — `TC-ACC-51`

- **Khởi tạo**: Ngân hàng `20.000.000 ₫`, Tiền mặt `2.000.000 ₫`, Tiết kiệm `5.000.000 ₫`, Dư nợ `0 ₫`.
- **Thực thi 10 giao dịch chuẩn**: Lương +15M (Bank), Ăn uống -100k (Cash), Rút ATM 2M (Bank->Cash), Chuyển tiết kiệm 5M (Bank->Saving), Vay 10M (Bank), Trả gốc 2M (Bank), Trả lãi 200k (Bank), Mua thẻ tín dụng 500k, Thanh toán thẻ 500k (Bank), Hoàn tiền ăn uống 50k (Cash).
- **Khẳng định Assert tự động đến 1 đồng**:
  - Ngân hàng === `35300000`
  - Tiền mặt === `3950000`
  - Tiết kiệm === `10000000`
  - Tổng tài sản === `49250000`
  - Dư nợ vay === `8000000`
  - Dư nợ thẻ tín dụng === `0`
  - Giá trị tài sản ròng === `41250000`
  - Thu nhập ròng === `15000000`
  - Chi phí ròng === `750000`
  - Chênh lệch thu chi === `14250000`
  - `moneyapp:reconcile-ledger` báo `0` sai lệch.
