# ROUTES — CẤU TRÚC ĐỊNH TUYẾN MONEY APP

---

## 1. Quy Ước Đặt Tên & Bảo Mật URL

- Toàn bộ route ứng dụng tài chính nằm trong middleware `['web', 'auth', 'pin.unlocked', 'noindex']`.
- Không sử dụng `register` công khai (chỉ dùng Artisan command `moneyapp:create-admin` hoặc quy trình khởi tạo lần đầu khi `users.count() === 0`).
- **Tuyệt đối không** đưa số dư, số tiền hoặc thông tin nhạy cảm vào URL query/path.
- Sử dụng Route Model Binding + Laravel Policy (`can:view,model`) cho mọi route có tham số ID.
- Mọi tên route dùng prefix tiếng Anh chuẩn hóa nhất quán (`dashboard`, `transactions.index`, `accounts.show`...), tiêu đề trang tiếng Việt quản lý tập trung qua `PageTitleHelper`.

---

## 2. Danh Sách Nhóm Route Chính (`routes/web.php`)

### 2.1. Guest & Authentication
| Method | URI | Name | Controller / Action |
| :--- | :--- | :--- | :--- |
| GET/POST | `/login` | `login` | `AuthenticatedSessionController` |
| POST | `/logout` | `logout` | `AuthenticatedSessionController@destroy` |
| GET/POST | `/forgot-password` | `password.request` | `PasswordResetLinkController` |
| GET/POST | `/reset-password/{token}` | `password.reset` | `NewPasswordController` |
| GET/POST | `/two-factor-challenge` | `two-factor.login` | `TwoFactorChallengeController` |
| GET/POST | `/confirm-password` | `password.confirm` | `ConfirmablePasswordController` |
| GET/POST | `/lock-screen` | `app.lock` | `AppPinLockController` |

### 2.2. Core Dashboard, Daily Finance & Transactions
| Method | URI | Name | Mô tả |
| :--- | :--- | :--- | :--- |
| GET | `/` | `home` | Điều hướng tới `dashboard` (nếu đã auth) hoặc `login` |
| GET | `/dashboard` | `dashboard` | Tổng quan tài chính cá nhân |
| GET | `/daily/{date?}` | `daily.show` | Quản lý tài chính hàng ngày (mặc định hôm nay) |
| POST | `/daily/{date}/confirm` | `daily.confirm` | Xác nhận đã nhập đủ hoặc không phát sinh |
| POST | `/daily/{date}/reopen` | `daily.reopen` | Mở lại ngày để bổ sung |
| RESOURCE | `/transactions` | `transactions.*` | Danh sách, tạo, chi tiết (drawer), sửa (đảo+thay thế), void |
| POST | `/transactions/{transaction}/void` | `transactions.void` | Hủy giao dịch có bút toán đảo |
| POST | `/transactions/{transaction}/duplicate` | `transactions.duplicate` | Nhân bản giao dịch |
| GET | `/transactions/quick-add` | `transactions.quick-add` | Trang/Modal nhập chi tiêu nhanh |

### 2.3. Accounts, Wallets, Categories & Tags
| Method | URI | Name | Mô tả |
| :--- | :--- | :--- | :--- |
| RESOURCE | `/accounts` | `accounts.*` | Ví tiền & tài khoản tài chính |
| POST | `/accounts/{account}/archive` | `accounts.archive` | Lưu trữ / đóng tài khoản |
| POST | `/accounts/{account}/restore` | `accounts.restore` | Khôi phục tài khoản |
| RESOURCE | `/categories` | `categories.*` | Danh mục thu chi đa cấp |
| POST | `/categories/{category}/merge` | `categories.merge` | Gộp danh mục |
| RESOURCE | `/tags` | `tags.*` | Thẻ gắn giao dịch |
| RESOURCE | `/payees` | `payees.*` | Đối tác / cửa hàng / người nhận |

### 2.4. Cash Flow, Planning, Budgets, Calendar & Bills
| Method | URI | Name | Mô tả |
| :--- | :--- | :--- | :--- |
| GET | `/cash-flow` | `cash-flow.index` | Dòng tiền thực tế |
| GET | `/forecast` | `forecast.index` | Dự báo dòng tiền 7–365 ngày & kịch bản |
| RESOURCE | `/plans` | `plans.*` | Kế hoạch tài chính theo kỳ |
| POST | `/plans/{plan}/carry-over` | `plans.carry-over` | Chuyển khoản dự kiến sang kỳ sau |
| RESOURCE | `/budgets` | `budgets.*` | Quản lý ngân sách |
| GET | `/calendar` | `calendar.index` | Lịch tài chính (Ngày/Tuần/Tháng/Agenda) |
| RESOURCE | `/bills` | `bills.*` | Hóa đơn & khoản phải thanh toán |
| POST | `/bills/{bill}/pay` | `bills.pay` | Thanh toán / liên kết giao dịch |
| RESOURCE | `/recurring` | `recurring.*` | Quy tắc giao dịch định kỳ |
| POST | `/recurring/occurrences/{occurrence}/confirm` | `recurring.confirm` | Xác nhận ghi sổ kỳ định kỳ |

### 2.5. Debts, Credit Cards, Installments, Savings & Assets
| Method | URI | Name | Mô tả |
| :--- | :--- | :--- | :--- |
| RESOURCE | `/debts` | `debts.*` | Công nợ vay & cho vay |
| POST | `/debts/{debt}/payments` | `debts.payments.store` | Trả nợ / thu hồi nợ tách gốc-lãi-phí |
| RESOURCE | `/credit-cards` | `credit-cards.*` | Thẻ tín dụng & sao kê |
| POST | `/credit-cards/{card}/pay` | `credit-cards.pay` | Thanh toán thẻ tín dụng |
| RESOURCE | `/installments` | `installments.*` | Quản lý trả góp |
| RESOURCE | `/savings` | `savings.*` | Quỹ tiết kiệm thực & ảo & mục tiêu |
| POST | `/savings/{goal}/contribute` | `savings.contribute` | Đóng góp / rút / chuyển quỹ |
| RESOURCE | `/assets` | `assets.*` | Tài sản & đầu tư |
| POST | `/assets/{asset}/valuations` | `assets.valuations.store` | Cập nhật định giá lịch sử |
| GET | `/net-worth` | `net-worth.index` | Giá trị tài sản ròng & biến động |

### 2.6. Reconciliation, Reports, Import/Export, Media & System
| Method | URI | Name | Mô tả |
| :--- | :--- | :--- | :--- |
| RESOURCE | `/reconciliations` | `reconciliations.*` | Đối soát số dư từng tài khoản |
| GET | `/reports` | `reports.index` | Trung tâm báo cáo & phân tích |
| GET | `/reports/drill-down` | `reports.drill-down` | Truy xuất giao dịch nguồn |
| GET | `/ledger` | `ledger.index` | Tra cứu nhật ký Sổ cái kép (read-only) |
| GET | `/period-locks` | `period-locks.index` | Quản lý khóa kỳ tài chính |
| POST | `/period-locks` | `period-locks.store` | Khóa kỳ / mở khóa (yêu cầu xác thực lại) |
| RESOURCE | `/imports` | `imports.*` | Import Excel/CSV/Sao kê |
| RESOURCE | `/exports` | `exports.*` | Export dữ liệu nền & tải file |
| GET | `/media/protected/{attachment}` | `media.protected` | Phục vụ ảnh hóa đơn/chứng từ có xác thực |
| GET | `/notifications` | `notifications.index` | Trung tâm thông báo |
| GET | `/audit-logs` | `audit-logs.index` | Lịch sử hoạt động & kiểm toán |
| GET/PATCH | `/settings/{section?}` | `settings.index` | Cài đặt tài khoản, tài chính, email, giao diện |
| GET/POST | `/backups` | `backups.index` | Backup mã hóa & Restore (xác thực lại) |
| GET | `/manifest.webmanifest` | `pwa.manifest` | Web App Manifest |
| GET | `/offline` | `pwa.offline` | Màn hình thông báo mất mạng |
