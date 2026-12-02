# Money App — Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân Thông Minh

Hệ thống web & PWA quản lý chi tiêu, thu nhập, ví tiền, dòng tiền thực tế & dự báo, ngân sách, hóa đơn, giao dịch định kỳ, công nợ, thẻ tín dụng, trả góp, tiết kiệm, tài sản và giá trị tài sản ròng bằng **Laravel 13** dựa trên nền tảng **Sổ Cái Kép (Double-entry Ledger)**.

- **Domain dự kiến**: `https://moneyapp.id.vn`
- **Ngôn ngữ / Múi giờ / Tiền tệ**: Tiếng Việt (`vi`) · `Asia/Ho_Chi_Minh` · `VND` (`1.000.000 ₫`)
- **Nền tảng kỹ thuật**: PHP `8.4` · Laravel `13.45` · MySQL `9.1` (`InnoDB`) · Blade · Livewire · Alpine.js · Tailwind CSS v4 · Vite

---

## Hệ Thống Tài Liệu Kiến Trúc & Ngữ Cảnh

Toàn bộ tài liệu phân tích, thiết kế và quy tắc nghiệp vụ nằm trong thư mục `/docs/`:

- **Chỉ thị AI Agent**: [AGENTS.md](AGENTS.md)
- **Ngữ cảnh trung tâm**: [docs/CONTEXT.md](docs/CONTEXT.md)
- **Yêu cầu hệ thống**: [docs/REQUIREMENTS.md](docs/REQUIREMENTS.md)
- **Kiến trúc tổng thể**: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)
- **Quy tắc nghiệp vụ & tài chính**: [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md) · [docs/FINANCIAL_RULES.md](docs/FINANCIAL_RULES.md)
- **Sổ cái kép & ánh xạ giao dịch**: [docs/LEDGER_DESIGN.md](docs/LEDGER_DESIGN.md) · [docs/TRANSACTION_MAPPING.md](docs/TRANSACTION_MAPPING.md)
- **Cơ sở dữ liệu & ERD**: [docs/DATABASE_DESIGN.md](docs/DATABASE_DESIGN.md) · [docs/ERD.md](docs/ERD.md)
- **Công thức báo cáo & Routes**: [docs/REPORT_FORMULAS.md](docs/REPORT_FORMULAS.md) · [docs/ROUTES.md](docs/ROUTES.md)
- **Design System & UI/UX**: [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) · [docs/UI_UX_GUIDELINES.md](docs/UI_UX_GUIDELINES.md)
- **Kế hoạch & Tiến độ**: [docs/DEVELOPMENT_PLAN.md](docs/DEVELOPMENT_PLAN.md) · [docs/PROGRESS.md](docs/PROGRESS.md)
- **Kiểm thử & Nghiệm thu**: [docs/TESTING_PLAN.md](docs/TESTING_PLAN.md) · [docs/TEST_MATRIX.md](docs/TEST_MATRIX.md)
- **Bảo mật & Triển khai**: [docs/SECURITY.md](docs/SECURITY.md) · [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)
- **Context chi tiết 35 modules**: [docs/modules/](docs/modules/)

---

## Trạng Thái Hiện Tại

- Đã hoàn tất **Phase 0 — Phân Tích Và Thiết Kế**.
- Chuẩn bị triển khai **Phase 1 — Foundation** theo [docs/DEVELOPMENT_PLAN.md](docs/DEVELOPMENT_PLAN.md).
