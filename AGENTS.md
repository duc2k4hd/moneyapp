# AGENTS.md — CHỈ THỊ CHÍNH THỨC CHO AI CODING AGENT (MONEY APP)

> Tài liệu này là **quy tắc bắt buộc** đối với mọi AI Coding Agent và lập trình viên làm việc trên dự án **Money App** (`https://moneyapp.id.vn`).

---

## 1. Quy Trình Bắt Buộc Trước Khi Code

Trước khi sửa hoặc tạo bất kỳ dòng code nào, AI Agent **bắt buộc** thực hiện theo thứ tự:
1. Đọc [docs/CONTEXT.md](docs/CONTEXT.md) để nắm kiến trúc, công nghệ, tiến độ và giới hạn tuyệt đối.
2. Đọc tài liệu context của module liên quan trong [docs/modules/](docs/modules/).
3. Đọc [docs/FINANCIAL_RULES.md](docs/FINANCIAL_RULES.md) trước khi thay đổi bất kỳ nghiệp vụ nào liên quan đến tiền, làm tròn, lãi suất, tỷ giá, hoàn tiền hoặc khóa kỳ.
4. Đọc [docs/LEDGER_DESIGN.md](docs/LEDGER_DESIGN.md) và [docs/TRANSACTION_MAPPING.md](docs/TRANSACTION_MAPPING.md) trước khi thay đổi logic giao dịch hoặc hạch toán.
5. Đọc [docs/REPORT_FORMULAS.md](docs/REPORT_FORMULAS.md) trước khi thay đổi công thức báo cáo, ngân sách, dòng tiền hoặc tài sản ròng.
6. Kiểm tra ảnh hưởng chéo đến các module phụ thuộc và lập danh sách edge cases trước khi triển khai.

---

## 2. Những Điều Tuyệt Đối Cấm Vi Phạm

- **Không** tự ý phá vỡ kiến trúc Modular Monolith hoặc tạo abstraction/repository dư thừa.
- **Không** dùng `float` hoặc `double` để tính toán hay lưu trữ tiền tệ. Mọi giá trị tiền lưu bằng `BIGINT` theo đơn vị nhỏ nhất (`minor_unit`) và tính tỷ lệ/lãi suất bằng `bcmath`.
- **Không** tạo logic tính hay cập nhật số dư riêng ngoài `LedgerPostingService`.
- **Không** sửa (`UPDATE`) hoặc xóa (`DELETE`) các bản ghi `journal_entries` / `journal_lines` đã ghi sổ (`posted`). Mọi sửa/hủy giao dịch đã ghi sổ phải đi qua bút toán đảo (`reversal`).
- **Không** xóa vật lý tài khoản tài chính hoặc danh mục đã có lịch sử giao dịch.
- **Không** tự ý sửa đổi công thức tài chính đã quy định trong `REPORT_FORMULAS.md`.
- **Không** sử dụng `created_at` làm ngày thống kê giao dịch; luôn dùng `effective_date` / `occurred_at` theo múi giờ `Asia/Ho_Chi_Minh`.
- **Không** dùng `eval()` cho bộ tính biểu thức nhập nhanh.
- **Không** tạo symlink công khai cho `storage/app/public/protected/`. Mọi ảnh hóa đơn và chứng từ tài chính phải phục vụ qua Controller có xác thực & phân quyền.
- **Không** chạy lệnh phá hủy database (`migrate:fresh`, `db:wipe`, `TRUNCATE`) trên database thật hoặc dùng dữ liệu tài chính thật để chạy test.
- **Không** bỏ qua kiểm thử hoặc sửa test để che giấu lỗi nghiệp vụ.
- **Không** hardcode tên website, domain, locale, timezone hoặc tiền tệ rải rác trong code (đọc từ `config/moneyapp.php`).

---

## 3. Quy Trình Bắt Buộc Sau Khi Code

1. Chạy bộ kiểm thử liên quan và regression tests trên môi trường test cô lập.
2. Kiểm tra lại toàn bộ tính cân bằng Ledger ($\sum \text{Debit} = \sum \text{Credit}$) và khớp số dư projection.
3. Kiểm tra UI và responsive (Desktop + Mobile `320px–1920px`).
4. Cập nhật tài liệu context module liên quan trong `/docs/modules/`, cập nhật [docs/PROGRESS.md](docs/PROGRESS.md), [docs/DECISIONS.md](docs/DECISIONS.md) (nếu có quyết định kiến trúc mới), [docs/KNOWN_ISSUES.md](docs/KNOWN_ISSUES.md) (nếu phát hiện lỗi ngoài phạm vi) và [docs/CHANGELOG.md](docs/CHANGELOG.md).
5. Báo cáo kết quả trung thực theo đúng định dạng chuẩn (chỉ nêu những file, hành vi và kết quả test thực tế đã chạy).

---

## 4. Quy Tắc Git Và Commit Message

Sau mỗi lần hoàn thành một nhóm thay đổi code, AI **chỉ đề xuất** commit message bằng tiếng Việt có dấu theo chuẩn Conventional Commits ngay trong đoạn chat.

### Các prefix được phép dùng:
- `feat(scope):` Thêm chức năng mới.
- `fix(scope):` Sửa lỗi.
- `refactor(scope):` Tái cấu trúc code.
- `perf(scope):` Tối ưu hiệu năng.
- `style(scope):` Điều chỉnh giao diện hoặc định dạng code.
- `test(scope):` Thêm hoặc sửa kiểm thử.
- `docs(scope):` Cập nhật tài liệu.
- `chore(scope):` Bảo trì dự án.
- `build(scope):` Thay đổi cấu hình build.
- `ci(scope):` Cập nhật CI/CD.
- `security(scope):` Cải thiện bảo mật.

### Yêu cầu tuyệt đối về Git:
- **Chỉ in** nội dung commit message trong đoạn chat.
- **Tuyệt đối không** chạy `git commit`, `git add`, `git push`, `git reset`, `git rebase`, `git checkout`, `git branch`.
- **Không** stage file tự động, **không** tạo hoặc chuyển branch tự động, **không** thay đổi lịch sử Git.
- **Không** in commit message dưới dạng câu lệnh shell (`git commit -m ...`) và **không** gửi lệnh commit xuống terminal.
- **Không** viết commit message mô tả chức năng chưa thực sự hoàn thành và kiểm thử xong.

---

## 5. Ngữ Cảnh Công Cụ Hệ Thống (Laravel Boost)

Gói `laravel/boost` (`^2.2`) đã được cài đặt sẵn trong `composer.json` (`require-dev`). Khi phát triển trên Laravel 13 (`13.45.0`, PHP `8.4.4`, MySQL `9.1.0`), agent luôn tuân thủ các chuẩn mực chính thức của Laravel 13 và các quy tắc bảo mật/tài chính nêu trên.
