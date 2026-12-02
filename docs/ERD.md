# ERD — SƠ ĐỒ THỰC THỂ QUAN HỆ MONEY APP

---

## 1. Sơ Đồ Core Finance & Double-entry Ledger

```mermaid
erDiagram
    users ||--o| user_settings : has
    users ||--o{ ledger_accounts : owns
    users ||--o{ financial_accounts : owns
    users ||--o{ categories : owns
    users ||--o{ transactions : records
    users ||--o{ journal_entries : posts

    currencies ||--o{ financial_accounts : denominates
    currencies ||--o{ transactions : denominates

    ledger_accounts ||--o| financial_accounts : backs
    ledger_accounts ||--o{ categories : maps
    ledger_accounts ||--o{ journal_lines : records

    financial_accounts ||--|| account_balance_projections : caches
    financial_accounts ||--o{ transactions : source_or_dest

    categories ||--o{ categories : parent_of
    categories ||--o{ transactions : classifies
    categories ||--o{ transaction_splits : classifies

    transactions ||--o{ transaction_splits : splits_into
    transactions ||--o{ journal_entries : generates
    transactions ||--o{ transaction_tags : tagged
    tags ||--o{ transaction_tags : tags
    payees ||--o{ transactions : counterparty

    journal_entries ||--|{ journal_lines : contains
    journal_entries ||--o| transaction_reversals : reversed_by
```

---

## 2. Sơ Đồ Kế Hoạch, Hóa Đơn, Công Nợ, Tài Sản & Hệ Thống

```mermaid
erDiagram
    users ||--o{ daily_finance_reviews : reviews
    users ||--o{ financial_plans : plans
    financial_plans ||--o{ financial_plan_items : contains
    financial_plan_items }o--o| transactions : linked_to

    users ||--o{ budgets : defines
    budgets ||--o{ budget_rules : scopes
    budgets ||--o{ budget_periods : tracks
    budget_periods ||--o{ budget_alert_logs : alerts

    users ||--o{ recurring_rules : schedules
    recurring_rules ||--o{ recurring_occurrences : generates
    recurring_occurrences }o--o| transactions : produces

    users ||--o{ bills : owes
    bills ||--o{ bill_payments : paid_by
    bill_payments }o--|| transactions : settles

    users ||--o{ debts : tracks
    debts ||--o{ debt_schedules : schedules
    debts ||--o{ debt_payments : settles
    debt_payments }o--|| transactions : posts

    financial_accounts ||--o| credit_cards : extends
    credit_cards ||--o{ credit_statements : closes

    users ||--o{ installments : tracks
    installments ||--o{ installment_schedules : schedules
    installments ||--o{ installment_payments : settles

    users ||--o{ savings_goals : targets
    savings_goals ||--o{ savings_allocations : allocates
    savings_goals ||--o{ savings_contributions : records

    users ||--o{ assets : owns
    assets ||--o{ asset_transactions : trades
    assets ||--o{ asset_valuations : values

    users ||--o{ reconciliations : performs
    reconciliations ||--o{ reconciliation_items : marks
    users ||--o{ financial_period_locks : locks
    users ||--o{ outbox_messages : queues
    outbox_messages ||--o{ notification_deliveries : logs
```
