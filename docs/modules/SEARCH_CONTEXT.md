# SEARCH_CONTEXT — MODULE TÌM KIẾM TOÀN CỤC & BỘ LỌC ĐÃ LƯU

## 1. Mục tiêu
Giúp người dùng tìm kiếm cực nhanh giao dịch, hóa đơn, công nợ, danh mục, ví tiền hoặc đối tác trên hàng trăm nghìn bản ghi với độ trễ tối thiểu và lưu lại các bộ lọc thường dùng.

## 2. Phạm vi
- Thanh tìm kiếm nhanh toàn cục (`Ctrl+K` trên desktop, biểu tượng kính lúp trên mobile).
- Bộ lọc nâng cao cho Giao dịch (khoảng ngày, khoảng số tiền, loại giao dịch, nhiều ví, nhiều danh mục, tags, payee, trạng thái ghi sổ, trạng thái đối soát, có chứng từ hay không).
- Lưu và tải lại bộ lọc (`saved_filters`).

## 3. Business rules
- Tìm kiếm thực hiện hoàn toàn trên **server-side** với debounce (`300ms`), phân trang chuẩn, tuyệt đối không tải toàn bộ lịch sử giao dịch về trình duyệt.
- Chỉ tìm kiếm trong phạm vi `user_id` hiện tại.
- Không truyền số dư hoặc dữ liệu nhạy cảm lên URL một cách dư thừa khi chia sẻ bộ lọc nội bộ; lưu cấu hình lọc vào bảng `saved_filters`.

## 4. Data model & Database relationships
- `saved_filters` (`user_id`, `module` `'transactions'|'reports'`, `name`, `criteria` `JSON`, `is_pinned`, `timestamps`).
- Tận dụng các composite indexes trên `transactions` (`(user_id, effective_date, status)`, `(user_id, type, effective_date)`, `(user_id, title)` / Fulltext nếu cần ở quy mô lớn).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /search` (`search.global`), `RESOURCE /saved-filters` (`saved-filters.*`).
- **Controllers**: `GlobalSearchController`, `SavedFilterController`.
- **Services**: `TransactionSearchService`.

## 6. Frontend components & Validation
- Components: `ui.command-palette` (`Ctrl+K`), `ui.filter-panel` (Drawer trên desktop / Bottom Sheet trên mobile).
- Validation: Escape ký tự đặc biệt SQL `LIKE` (`%`, `_`), validate mảng IDs danh mục/ví hợp lệ.

## 7. Financial mappings & Công thức tính toán
- Tổng hợp nhanh ở chân bảng kết quả lọc (Tổng thu / Tổng chi / Chênh lệch của tập kết quả đang lọc) tính trên DB bằng query tối ưu dùng `BIGINT`, không cộng bằng JS trên trang hiện tại.

## 8. Module phụ thuộc
- `TRANSACTION`, `ACCOUNT`, `CATEGORY`, `BILL`, `DEBT`.

## 9. Edge cases & Test cases
- **Edge cases**: Tìm kiếm chuỗi chứa ký tự `%` hoặc `_` trong tiếng Việt có dấu; lọc theo danh mục cha phải bao gồm cả giao dịch gắn vào danh mục con của nó; bộ lọc lưu sẵn tham chiếu tới danh mục đã bị gộp.
- **Test cases**: `TC-SRC-01` (tìm tiếng Việt có dấu chính xác & chống wildcard `%`), `TC-SRC-02` (tốc độ tìm kiếm trên 100.000 giao dịch), `TC-SRC-03` (lưu và áp dụng lại bộ lọc).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `SearchController`, route `search.index` (`/search`), `search/index.blade.php` tìm kiếm toàn cục trên giao dịch, tài khoản, hóa đơn, công nợ, tài sản, mục tiêu tiết kiệm (cô lập theo `user_id`), link sidebar và `GlobalSearchTest`.
- **Chưa hoàn thành**: Bộ lọc đã lưu (`saved_filters`) và phím tắt `Ctrl+K` (tùy chọn mở rộng sau).
- **Lỗi đã biết**: Chưa có.
