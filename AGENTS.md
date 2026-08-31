# AGENTS.md — tinyUrl

AI assistant context for the **tinyUrl** project. Read this before making any changes.

---

## Project Overview

tinyUrl is a URL shortening service backed by a MySQL-compatible relational database (`inest_stg_db`). It stores user accounts, shortened URLs (with optional expiry), and per-click analytics. The current repository contains the database schema layer; application-layer code (API, redirect handler, etc.) is not yet present.

---

## Technology Stack

| Layer | Technology |
|---|---|
| Database | MySQL 8+ (InnoDB engine) |
| Charset | `utf8mb4` / `utf8mb4_unicode_ci` (general), `utf8mb4_bin` (short codes — case-sensitive) |
| Schema management | Plain `.sql` migration scripts |
| Version control | Git (single `main` branch) |

No ORM, no application framework, and no build tooling are currently present.

---

## Database Schema

All tables live in the `inest_stg_db` schema.

### `tiny_users`
Stores registered user accounts.

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | Auto-increment |
| `email` | `VARCHAR(255)` | Unique, NOT NULL |
| `password_hash` | `VARCHAR(255)` | Bcrypt/Argon2 hash, NOT NULL |
| `first_name` | `VARCHAR(100)` | Nullable |
| `last_name` | `VARCHAR(100)` | Nullable |
| `status` | `ENUM('active','suspended','deactivated')` | Default `active` |
| `created_at` | `TIMESTAMP` | Auto-set on insert |
| `updated_at` | `TIMESTAMP` | Auto-updated on change |

**Indexes:** `UNIQUE KEY idx_email (email)`

---

### `urls`
Core table — maps short codes to original URLs.

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | Auto-increment |
| `short_code` | `VARCHAR(10)` | Unique, case-sensitive (`utf8mb4_bin`) |
| `original_url` | `TEXT` | NOT NULL |
| `user_id` | `BIGINT UNSIGNED` | Nullable FK → `tiny_users.id` |
| `expires_at` | `TIMESTAMP` | Nullable — NULL means no expiry |
| `created_at` | `TIMESTAMP` | Auto-set on insert |
| `updated_at` | `TIMESTAMP` | Auto-updated on change |

**Indexes:** `UNIQUE idx_short_code`, `idx_user_id`, `idx_expires_at`
**FK:** `fk_urls_user_id` → `tiny_users(id)` ON DELETE SET NULL ON UPDATE CASCADE

---

### `url_analytics`
Click-level event log for each redirect.

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | Auto-increment |
| `url_id` | `BIGINT UNSIGNED` | NOT NULL FK → `urls.id` |
| `clicked_at` | `TIMESTAMP` | Auto-set on insert |
| `ip_address` | `VARCHAR(45)` | IPv4/IPv6, nullable |
| `user_agent` | `TEXT` | Nullable |
| `referrer` | `TEXT` | Nullable |

**Indexes:** `idx_url_id`, `idx_clicked_at`
**FK:** `fk_analytics_urls` → `urls(id)` ON DELETE CASCADE

---

## Entity Relationships

```
tiny_users (1) ──── (0..*) urls (1) ──── (0..*) url_analytics
              FK: SET NULL          FK: CASCADE
```

- Deleting a **user** nullifies `urls.user_id` (URLs are preserved, unowned).
- Deleting a **url** cascades and removes all its analytics rows.

---

## Migration Files

| File | Purpose |
|---|---|
| `create_users_table.sql` | Creates `tiny_users` |
| `create_urls_table.sql` | Creates `urls` |
| `create_url_analytics_table.sql` | Creates `url_analytics` with FK to `urls` |
| `add_fk_urls_user_id.sql` | Adds FK `urls.user_id → tiny_users.id` (run after both tables exist) |

**Execution order (fresh database):**
```sql
SOURCE create_users_table.sql;
SOURCE create_urls_table.sql;
SOURCE create_url_analytics_table.sql;
SOURCE add_fk_urls_user_id.sql;   -- must be last; both parent tables must exist
```

---

## Development Commands

No build system is configured yet. All operations are raw SQL.

```bash
# Connect to the database
mysql -u <user> -p inest_stg_db

# Run a specific migration
mysql -u <user> -p inest_stg_db < create_users_table.sql

# Run all migrations in order
mysql -u <user> -p inest_stg_db < create_users_table.sql \
  && mysql -u <user> -p inest_stg_db < create_urls_table.sql \
  && mysql -u <user> -p inest_stg_db < create_url_analytics_table.sql \
  && mysql -u <user> -p inest_stg_db < add_fk_urls_user_id.sql
```

---

## Coding & Schema Conventions

1. **Engine:** Always `InnoDB` — required for FK support and ACID transactions.
2. **PK type:** `BIGINT UNSIGNED AUTO_INCREMENT` on all tables.
3. **Timestamps:** Use `TIMESTAMP DEFAULT CURRENT_TIMESTAMP` for `created_at`; add `ON UPDATE CURRENT_TIMESTAMP` for `updated_at`.
4. **Charset:** Default to `utf8mb4 COLLATE utf8mb4_unicode_ci`. Use `utf8mb4_bin` only where case-sensitivity matters (e.g., `short_code`).
5. **Nullable FKs:** When a FK column is nullable (e.g., `urls.user_id`), use `ON DELETE SET NULL` — not `ON DELETE CASCADE` — so child rows survive parent deletion.
6. **Non-nullable FKs:** Use `ON DELETE CASCADE` (e.g., `url_analytics.url_id`).
7. **Index before FK:** InnoDB requires an index on FK columns. Always define the `INDEX` before the `CONSTRAINT` in `CREATE TABLE`, or verify the index exists before `ALTER TABLE ADD CONSTRAINT`.
8. **Migration naming:** Use `add_`, `drop_`, `alter_` prefixes to indicate intent. Never modify existing `create_*.sql` files; add new migration files instead.
9. **Schema prefix:** Always qualify table references with `inest_stg_db.` in standalone scripts; omit in scripts that open with `USE inest_stg_db;`.
10. **No stored procedures / triggers** unless explicitly required — keep logic in the application layer.

---

## AI Assistant Guidelines

- **Read schema files before editing.** Column types (especially signedness on FKs) must match exactly — a mismatch will cause `errno 150`.
- **Check for existing indexes** on FK columns before adding constraints — InnoDB will error if you add a duplicate index.
- **Do not drop `IF EXISTS` guards** from `CREATE TABLE` statements.
- **Preserve collation choices** — mixing `utf8mb4_bin` and `utf8mb4_unicode_ci` on joined columns causes implicit conversion and can break index use.
- **New tables** must follow the PK/charset/engine conventions above.
- **New migration files** belong in the project root alongside existing `.sql` files.
- **Do not commit credentials** — connection strings and passwords must never appear in `.sql` files or version-controlled config.
