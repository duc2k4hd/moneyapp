# CHANGELOG — LỊCH SỬ THAY ĐỔI DỰ ÁN MONEY APP

Tất cả các thay đổi đáng chú ý của dự án sẽ được ghi nhận tại đây theo chuẩn [Keep a Changelog](https://keepachangelog.com/vi/1.1.0/).

---

## [Unreleased] — Phase 1 (`P1-01`) (2026-12-02)

### Added
- `config/moneyapp.php`: Cấu hình tập trung thương hiệu, domain, múi giờ `Asia/Ho_Chi_Minh`, tiền tệ `VND`, định dạng ngày/giờ và tiêu đề trang.
- `app/Services/MoneyMath.php`: Thư viện tính toán tiền tệ `BIGINT` minor unit kết hợp `bcmath`, làm tròn `HALF_UP` và bảo toàn tổng phân bổ.
- `app/Services/MoneyFormatter.php`: Định dạng chuẩn `1.000.000 ₫`, hỗ trợ Privacy Mode và kiểm tra định dạng nhập liệu VND.
- `app/Services/SafeMathParser.php`: Bộ phân tích biểu thức nhập nhanh theo thuật toán Shunting-yard + `bcmath` (không dùng `eval`).
- `app/Services/DateBoundaryHelper.php` & `app/Services/PageTitleHelper.php`.
- Unit tests cho toàn bộ 5 service lõi trong `tests/Unit/` (23/23 tests passed).

## [Unreleased] — Phase 0 (2026-12-02)

### Added
- Hoàn tất kiểm toán cấu trúc dự án Laravel `13.45.0` / PHP `8.4.4` / MySQL `9.1.0`.
- Khởi tạo hệ thống tài liệu nền tảng (`/docs/*.md`): `CONTEXT`, `REQUIREMENTS`, `ARCHITECTURE`, `BUSINESS_RULES`, `FINANCIAL_RULES`, `LEDGER_DESIGN`, `TRANSACTION_MAPPING`, `DATABASE_DESIGN`, `ERD`, `REPORT_FORMULAS`, `ROUTES`, `DESIGN_SYSTEM`, `UI_UX_GUIDELINES`, `DEVELOPMENT_PLAN`, `PROGRESS`, `TESTING_PLAN`, `TEST_MATRIX`, `SECURITY`, `DEPLOYMENT`, `DECISIONS`, `KNOWN_ISSUES`, `CHANGELOG`.
- Khởi tạo tài liệu ngữ cảnh cho toàn bộ 35 module nghiệp vụ trong `/docs/modules/`.
