# DECISIONS — NHẬT KÝ QUYẾT ĐỊNH KIẾN TRÚC (ADR)

---

## ADR-001: Biểu Diễn Tiền Tệ Bằng `BIGINT` Theo Đơn Vị Nhỏ Nhất (`minor_unit`)
- **Ngày**: 2026-12-02
- **Trạng thái**: Đã phê duyệt
- **Ngữ cảnh**: Cần độ chính xác 0 đồng sai số trong hàng triệu dòng bút toán, chủ yếu là `VND` (không có phần thập phân), đồng thời mở rộng được sang ngoại tệ nếu cần.
- **Quyết định**: Lưu toàn bộ số tiền trong CSDL bằng `BIGINT` theo đơn vị nhỏ nhất (`amount_minor`, `base_amount_minor`), kết hợp `currencies.decimal_places` và `exchange_rate` (`DECIMAL(20,8)`). Mọi phép nhân/chia dùng `bcmath` và làm tròn `HALF_UP`.
- **Hệ quả**: Tốc độ cộng/trừ số nguyên trên MySQL và PHP rất nhanh, tuyệt đối không gặp lỗi làm tròn IEEE-754 của `float`.

## ADR-002: Sổ Cái Kép Bất Biến (Append-Only Double-Entry Ledger)
- **Ngày**: 2026-12-02
- **Trạng thái**: Đã phê duyệt
- **Quyết định**: `journal_entries` và `journal_lines` là append-only 100%. Mọi thay đổi/hủy giao dịch đã `posted` bắt buộc tạo bút toán đảo liên kết qua `transaction_reversals`, không bao giờ `UPDATE` hay `DELETE` dòng đã ghi sổ.
- **Hệ quả**: Bảo toàn lịch sử kiểm toán tuyệt đối, dễ đối soát và khôi phục số dư.

## ADR-003: Tách `account_balance_projections` Làm Bảng Chiếu Đọc Nhanh
- **Ngày**: 2026-12-02
- **Trạng thái**: Đã phê duyệt
- **Quyết định**: Dùng `account_balance_projections` cập nhật đồng bộ trong cùng DB transaction với `LedgerPostingService` sau khi khóa `ledger_accounts` theo thứ tự `id ASC`. Bảng này không phải nguồn sự thật độc lập và luôn dựng lại được từ `journal_lines`.
- **Hệ quả**: Tốc độ tải Dashboard/Ví `< 5ms`, không deadlock khi ghi song song, vẫn giữ 100% chân lý tại Ledger.

## ADR-004: Bảo Mật Thư Mục `storage/app/public/protected/` Bằng Symlink Chọn Lọc
- **Ngày**: 2026-12-02
- **Trạng thái**: Đã phê duyệt
- **Quyết định**: Không chạy symlink toàn bộ `storage/app/public` ra `public/storage`. Cấu hình `config/filesystems.php` chỉ tạo symlink cho `branding`, `avatars`, `wallets`, `categories`, `pwa`. Toàn bộ ảnh hóa đơn/chứng từ trong `protected/` phục vụ qua Controller có middleware `auth` và Policy.
- **Hệ quả**: Đáp ứng yêu cầu lưu ảnh trong `storage/app/public/` mà vẫn ngăn chặn hoàn toàn truy cập trực tiếp qua URL công khai.

## ADR-005: Build Frontend Assets Vào `public/assets/build/` Và Font Self-Hosted
- **Ngày**: 2026-12-02
- **Trạng thái**: Đã phê duyệt
- **Quyết định**: Cấu hình `laravel-vite-plugin` xuất output vào `public/assets/build/` (thay cho `public/build` mặc định) và tự lưu font `Be Vietnam Pro` / `Inter` trong `public/assets/fonts/`.
- **Hệ quả**: Tuân thủ cấu trúc `public/assets/` bắt buộc, không phụ thuộc CDN bên ngoài.

## ADR-006: Livewire + Blade + Alpine.js Cho Presentation Layer
- **Ngày**: 2026-12-02
- **Trạng thái**: Đã phê duyệt
- **Quyết định**: Dùng Blade + Livewire + Alpine.js + Tailwind CSS v4 + Chart.js thay vì SPA React/Vue riêng biệt.
- **Hệ quả**: Không trùng lặp framework frontend, tận dụng tối đa FormRequests/Policies/Validation của Laravel ở backend.
