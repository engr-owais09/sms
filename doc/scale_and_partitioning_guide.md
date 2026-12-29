# EduCore SaaS — Scaling, PgBouncer & Partitioning Guide

This guide documents how EduCore scales from pilot campuses to 500–2,000+ institutes while maintaining strict PostgreSQL Row-Level Security (RLS) isolation.

---

## 1. Capacity Envelope (Single Shared PostgreSQL + RLS)

| Tier | Schools / Academies | Active Students | Recommended Architecture |
| :--- | :--- | :--- | :--- |
| **Stage 1 (Current)** | 1 – 250 | Up to 150,000 | Single PostgreSQL 16 + RLS (`educore_app`), Redis cache/queue, composite `(tenant_id, ...)` indexes |
| **Stage 2 (Growth)** | 250 – 1,000 | 150,000 – 750,000 | Add **PgBouncer** (`pool_mode = transaction`), monthly/yearly partitioning on high-growth tables, separate queue pools, and 1 read replica for reports/exports |
| **Stage 3 (Enterprise)** | 1,000+ / Mega Chains | 1,000,000+ | Optional dedicated DB shard (`tenants.db_connection`) for flagship networks paying an enterprise tier |

> **Why not separate DBs per small school?**  
> Running 500 separate databases multiplies migration time, connection pool overhead, and backup complexity. Shared PostgreSQL with enforced RLS provides strong tenant isolation with one schema and low infrastructure cost.

---

## 2. PgBouncer Transaction Pooling & Critical RLS Rule

When connecting Laravel to PostgreSQL through **PgBouncer** in `pool_mode = transaction`:

```ini
[pgbouncer]
listen_addr = 127.0.0.1
listen_port = 6432
pool_mode = transaction
max_client_conn = 1000
default_pool_size = 40
ignore_startup_parameters = extra_float_digits
```

> **CRITICAL RLS Safety Rule:**  
> Under `pool_mode = transaction`, PostgreSQL connections are returned to the pool immediately after every `COMMIT`/`ROLLBACK`.  
> - **NEVER** rely on session-level `SET app.current_tenant_id` across requests when PgBouncer transaction pooling is enabled.
> - **ALWAYS** execute tenant-scoped writes and reads inside a database transaction using `SET LOCAL` (`PostgresTenantContext::set($tenantId, isLocal: true)`).
> - EduCore's `AppServiceProvider` already listens to `TransactionBeginning` and automatically applies `PostgresTenantContext::set($tenantId, ..., isLocal: true)` on PostgreSQL transactions!

---

## 3. Declarative Table Partitioning Blueprint (Stage 2)

Partition only the highest-growth append-heavy tables when they cross **10–20 million rows**:

1. **`school_attendance_records`** — `PARTITION BY RANGE (created_at)` (yearly or quarterly partitions)
2. **`journal_entry_lines`** — `PARTITION BY RANGE (created_at)` (yearly partitions aligned to fiscal years)
3. **`fee_invoices`** — `PARTITION BY RANGE (issue_date)` (yearly partitions)

Example (expand/contract maintenance window):

```sql
CREATE TABLE school_attendance_records_2027
    PARTITION OF school_attendance_records
    FOR VALUES FROM ('2027-01-01') TO ('2028-01-01');
```

Before partitioning any table:
- Confirm all primary/unique keys include the partition key.
- Verify RLS policies are enabled and forced on the parent table (PostgreSQL 16 propagates RLS checks to child partitions).
- Keep automated partition creation scheduled 60 days ahead of the new year.

---

## 4. Queue Isolation & Read Replicas

- **Prevent "Noisy Neighbor" Slowdowns:** Run dedicated Supervisor/Docker worker queues so one school generating 5,000 PDF vouchers cannot block password resets or webhook payments:
  - `critical`: `payment_webhooks`, `auth_emails`, `messaging_alerts`
  - `default`: `exports`, `bulk_imports`
  - `batch`: `monthly_vouchers`, `bulk_pdfs`
- **Read Replica for Heavy Reports:** Point `Trial Balance`, `Income Statement (P&L)`, `Defaulters`, and `Student Export` queries to a read-only PostgreSQL replica connection (`pgsql_read`) once sustained load exceeds 60% primary CPU.

---

## 5. Optional Enterprise Dedicated Shard

For a 20,000+ student chain requiring dedicated CPU/compliance isolation:
1. Add nullable `db_connection` (`string(40)`) to `tenants`.
2. Configure the dedicated connection in `config/database.php` (still using a non-superuser `educore_app` role!).
3. Run migrations on each shard during deployment and route via middleware only for enterprise tenants.
