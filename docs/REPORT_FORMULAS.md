# REPORT_FORMULAS — CÔNG THỨC BÁO CÁO VÀ PHÂN TÍCH TÀI CHÍNH

> Mọi màn hình Dashboard, Báo cáo, Ngân sách, Dòng tiền, Công nợ và Tài sản Ròng **bắt buộc** sử dụng thống nhất các công thức dưới đây. Mọi phép tính chia tỷ lệ phải xử lý mẫu số bằng `0` bằng cách trả về `null` (hiển thị `"Chưa có dữ liệu"` hoặc `"Không áp dụng"`).

---

## 1. Nhóm Công Thức Thu Nhập & Chi Phí

Ký hiệu trên tập các `journal_lines` thuộc `journal_entries` đang hiệu lực (chưa bị đảo trong `transaction_reversals`) và có `effective_date` trong kỳ $[D_{\text{start}}, D_{\text{end}}]$ theo `Asia/Ho_Chi_Minh`:

1. **Tổng Thu Nhập Gộp (Gross Income)**:
   $$\text{GrossIncome} = \sum \text{Credit}(\text{LedgerAccount.type} = \text{income})$$
2. **Các Khoản Giảm Thu Nhập (Income Refunds/Reversals)**:
   $$\text{IncomeReduction} = \sum \text{Debit}(\text{LedgerAccount.type} = \text{income})$$
3. **Thu Nhập Ròng (Net Income)**:
   $$\text{NetIncome} = \text{GrossIncome} - \text{IncomeReduction}$$
4. **Tổng Chi Phí Gộp (Gross Expense)**:
   $$\text{GrossExpense} = \sum \text{Debit}(\text{LedgerAccount.type} = \text{expense})$$
5. **Hoàn Chi Phí Hợp Lệ (Expense Refunds)**:
   $$\text{ExpenseRefund} = \sum \text{Credit}(\text{LedgerAccount.type} = \text{expense})$$
6. **Chi Tiêu Ròng (Net Expense)**:
   $$\text{NetExpense} = \text{GrossExpense} - \text{ExpenseRefund}$$
7. **Chênh Lệch Thu Chi (Income-Expense Surplus/Deficit)**:
   $$\text{Surplus} = \text{NetIncome} - \text{NetExpense}$$
8. **Tỷ Lệ Tiết Kiệm Theo Thu Chi (Income Savings Rate)**:
   $$\text{SavingsRate}(\%) = \begin{cases} \text{RoundHalfUp}\left(\frac{\text{Surplus}}{\text{NetIncome}} \times 100, 1\right), & \text{nếu } \text{NetIncome} > 0 \\ \text{null}, & \text{nếu } \text{NetIncome} \le 0 \end{cases}$$
   *Lưu ý*: Chỉ số này khác với **Tổng tiền đóng góp vào Quỹ Tiết Kiệm** ($\sum \text{saving\_transfer} + \sum \text{savings\_contributions}$). Báo cáo phải hiển thị rõ cả hai chỉ số tách biệt.

---

## 2. Nhóm Công Thức Số Dư & Tài Sản Ròng (Net Worth)

Tại thời điểm kết thúc ngày $D$ (tức `effective_date <= D`):

1. **Số dư tài khoản Asset**:
   $$\text{AssetBalance}(A, D) = \sum_{\text{date} \le D} \text{Debit}(A) - \sum_{\text{date} \le D} \text{Credit}(A)$$
2. **Dư nợ tài khoản Liability**:
   $$\text{LiabilityBalance}(L, D) = \sum_{\text{date} \le D} \text{Credit}(L) - \sum_{\text{date} \le D} \text{Debit}(L)$$
3. **Tổng Tiền Khả Dụng (Available Cash)**:
   $$\text{AvailableCash}(D) = \sum_{A \in \text{Accounts}(\text{include\_in\_available\_cash} = 1)} \text{AssetBalance}(A, D)$$
   *(Mặc định gồm Tiền mặt, Tài khoản ngân hàng, Ví điện tử. Không bao gồm hạn mức thẻ tín dụng, bất động sản, khoản cho vay).*
4. **Tổng Tài Sản (Total Assets)**:
   $$\text{TotalAssets}(D) = \sum_{A \in \text{AssetAccounts}(\text{include\_in\_net\_worth}=1)} \text{AssetBalance}(A, D) + \sum_{S \in \text{StandaloneAssets}} \text{ValuationAt}(S, D)$$
   *Quy tắc chống đếm trùng*: Tài sản gắn với tài khoản đầu tư không được cộng lặp 2 lần ở cả `financial_accounts` và `assets`. Giá trị tại ngày $D$ lấy từ `asset_valuations` có `valued_at <= D` gần nhất (không lấy giá thị trường hôm nay áp cho lịch sử).
5. **Tổng Nợ Phải Trả (Total Liabilities)**:
   $$\text{TotalLiabilities}(D) = \sum_{L \in \text{LiabilityAccounts}} \text{LiabilityBalance}(L, D)$$
   *(Bao gồm dư nợ thẻ tín dụng, dư nợ các khoản vay phải trả, dư nợ trả góp).*
6. **Giá Trị Tài Sản Ròng (Net Worth)**:
   $$\text{NetWorth}(D) = \text{TotalAssets}(D) - \text{TotalLiabilities}(D)$$

---

## 3. Nhóm Công Thức Dòng Tiền (Cash Flow)

Xét phạm vi tập tài khoản $S$ (mặc định là toàn bộ tài khoản tiền: Cash, Bank, E-wallet, Saving; hoặc tập tài khoản được người dùng lọc):

1. **Số Dư Đầu Kỳ (Opening Balance of Period)**:
   $$\text{OpeningBalance}(S, D_{\text{start}}) = \sum_{A \in S} \text{Balance}(A, D_{\text{start}} - 1\text{ ngày})$$
2. **Tổng Dòng Tiền Vào (Total Inflow)**:
   - Tất cả bút toán ghi tăng (`Debit`) vào các tài khoản $A \in S$, **LOẠI TRỪ** các bút toán có nguồn đối ứng (`Credit`) cũng nằm trong chính tập tài khoản $S$ (tức chuyển tiền nội bộ trong cùng phạm vi báo cáo $S$).
3. **Tổng Dòng Tiền Ra (Total Outflow)**:
   - Tất cả bút toán ghi giảm (`Credit`) từ các tài khoản $A \in S$, **LOẠI TRỪ** các bút toán có đích đối ứng (`Debit`) cũng nằm trong chính tập tài khoản $S$.
4. **Dòng Tiền Ròng (Net Cash Flow)**:
   $$\text{NetCashFlow} = \text{TotalInflow} - \text{TotalOutflow}$$
5. **Số Dư Cuối Kỳ (Closing Balance)**:
   $$\text{ClosingBalance}(S, D_{\text{end}}) = \text{OpeningBalance}(S, D_{\text{start}}) + \text{NetCashFlow}$$
   *Kiểm chứng*: Giá trị này luôn bằng chính xác $\sum_{A \in S} \text{Balance}(A, D_{\text{end}})$.

---

## 4. Nhóm Công Thức Ngân Sách (Budget)

Cho một kỳ ngân sách `budget_period`:

1. **Hạn Mức Hiệu Lực (Effective Limit)**:
   $$\text{EffectiveLimit} = \text{BaseLimit} + \text{RolloverFromPreviousPeriod}$$
   *(Nếu cấu hình `rollover_mode = none`: `Rollover = 0`. Nếu `surplus_only`: `max(0, PrevRemaining)`. Nếu `surplus_and_deficit`: `PrevRemaining` có thể âm nhưng giới hạn bởi `rollover_cap_minor` nếu có).*
2. **Chi Tiêu Hợp Lệ Trong Kỳ Ngân Sách (Budget Spent)**:
   $$\text{BudgetSpent} = \sum \text{Chi phí thuộc phạm vi danh mục/tài khoản của ngân sách} - \sum \text{Hoàn tiền của các khoản chi đó}$$
   *(Lưu ý: Dùng `transaction_splits` nếu giao dịch có chia danh mục).*
3. **Ngân Sách Còn Lại (Remaining)**:
   $$\text{Remaining} = \text{EffectiveLimit} - \text{BudgetSpent}$$
4. **Số Tiền Vượt Hạn Mức (Overspent)**:
   $$\text{Overspent} = \max(0, \text{BudgetSpent} - \text{EffectiveLimit})$$
5. **Tỷ Lệ Sử Dụng (Utilization %)**:
   $$\text{Utilization}(\%) = \begin{cases} \text{RoundHalfUp}\left(\frac{\text{BudgetSpent}}{\text{EffectiveLimit}} \times 100, 1\right), & \text{nếu } \text{EffectiveLimit} > 0 \\ \text{null}, & \text{nếu } \text{EffectiveLimit} \le 0 \end{cases}$$

---

## 5. Nhóm Công Thức Dự Báo Dòng Tiền & Phát Hiện Bất Thường

1. **Dự Báo Số Dư Ngày $t$ ($t \in [1, H]$)**:
   $$\text{ForecastBalance}(t) = \text{ForecastBalance}(t-1) + \text{ExpectedInflow}(t) - \text{ExpectedOutflow}(t)$$
   Với $\text{ForecastBalance}(0) = \text{AvailableCash}(\text{today})$.
   *Quy tắc chống đếm trùng nguồn dự báo*: Mỗi nghĩa vụ tài chính (`Bill`, `DebtSchedule`, `InstallmentSchedule`, `RecurringRule`, `FinancialPlanItem`) chỉ được đưa vào luồng dự báo 1 lần theo mức ưu tiên: Giao dịch `pending` đã sinh -> Hóa đơn/Lịch trả nợ cụ thể -> Quy tắc định kỳ chưa sinh -> Khoản kế hoạch chung (chưa gắn hóa đơn/định kỳ).
2. **Ước Tính Thời Gian Đạt Mục Tiêu Tiết Kiệm**:
   $$\text{MonthsToGoal} = \begin{cases} \left\lceil \frac{\max(0, \text{TargetAmount} - \text{CurrentAmount})}{\text{PlannedMonthlyContribution}} \right\rceil, & \text{nếu } \text{PlannedMonthlyContribution} > 0 \\ \text{null}, & \text{nếu } \le 0 \end{cases}$$
3. **Phát Hiện Bất Thường Thống Kê**:
   - **Chi tiêu tăng đột biến theo danh mục**: Khi $\text{Spent}_{\text{current}} > \text{Avg}_{\text{3\_prev\_periods}} \times (1 + \text{threshold\_pct})$ (mặc định `25%`).
   - **Khoản định kỳ tăng giá**: Khi kỳ mới có `amount_minor` tăng so với kỳ liền trước của cùng `recurring_rule_id`.
   - **Giao dịch nghi trùng**: Khi tồn tại >= 2 giao dịch cùng `financial_account_id`, cùng `amount_minor`, cùng `type`, và $|\Delta t| \le 5\text{ phút}$ (chỉ gắn cờ cảnh báo để người dùng kiểm tra, không tự xóa).
