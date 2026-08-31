# tinyUrl

A URL shortening service with user accounts, expirable short links, and per-click analytics — backed by MySQL.

---

## Overview

tinyUrl maps long URLs to short, unique codes (e.g. `/go/aB3xQ1`). Users can optionally register accounts to manage their links. Every redirect is logged for analytics. The current repository contains the full relational database schema; the application layer (REST API, redirect handler) is not yet implemented.

---

## Database Schema

**Database:** `inest_stg_db` | **Engine:** InnoDB | **Charset:** `utf8mb4`

### Tables

| Table | Purpose |
|---|---|
| `tiny_users` | Registered user accounts |
| `urls` | Short code → original URL mappings |
| `url_analytics` | Click-level event log per redirect |

### Relationships

```
tiny_users (1) ──── (0..*) urls (1) ──── (0..*) url_analytics
              ON DELETE SET NULL    ON DELETE CASCADE
```

- Deleting a **user** orphans their URLs (preserves links, clears ownership).
- Deleting a **URL** cascades and removes all associated analytics rows.

### Key Columns

**`tiny_users`**
- `id` — `BIGINT UNSIGNED` PK, auto-increment
- `email` — unique, NOT NULL
- `password_hash` — bcrypt/Argon2, NOT NULL
- `status` — `ENUM('active', 'suspended', 'deactivated')`, default `active`

**`urls`**
- `short_code` — `VARCHAR(10)`, unique, case-sensitive (`utf8mb4_bin`)
- `original_url` — `TEXT`, NOT NULL
- `user_id` — nullable FK → `tiny_users.id`
- `expires_at` — nullable `TIMESTAMP`; NULL = no expiry

**`url_analytics`**
- `url_id` — NOT NULL FK → `urls.id`
- `ip_address` — `VARCHAR(45)` (supports IPv4 + IPv6)
- `user_agent`, `referrer` — nullable `TEXT`

---

## Migration Files

| File | Description |
|---|---|
| `create_users_table.sql` | Creates `tiny_users` |
| `create_urls_table.sql` | Creates `urls` |
| `create_url_analytics_table.sql` | Creates `url_analytics` with FK to `urls` |
| `add_fk_urls_user_id.sql` | Adds FK `urls.user_id → tiny_users.id` |

### Run Migrations (fresh database)

```bash
mysql -u <user> -p inest_stg_db < create_users_table.sql \
  && mysql -u <user> -p inest_stg_db < create_urls_table.sql \
  && mysql -u <user> -p inest_stg_db < create_url_analytics_table.sql \
  && mysql -u <user> -p inest_stg_db < add_fk_urls_user_id.sql
```

> `add_fk_urls_user_id.sql` must run last — it references both `urls` and `tiny_users`.

### Connect to the database

```bash
mysql -u <user> -p inest_stg_db
```

---

## Tech Stack

| Component | Technology |
|---|---|
| Database | MySQL 8+ |
| Storage engine | InnoDB |
| Schema management | Plain `.sql` migration scripts |
| Version control | Git |

---

## Project Status

- [x] Database schema — `tiny_users`, `urls`, `url_analytics`
- [x] Foreign key relationships
- [ ] Application layer (REST API)
- [ ] URL redirect handler
- [ ] Authentication / session management
- [ ] Admin dashboard / analytics UI
