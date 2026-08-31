-- Migration: Add FK constraint on urls.user_id -> tiny_users.id
-- Both tables: inest_stg_db
-- urls.user_id is NULLABLE (DEFAULT NULL), so ON DELETE SET NULL is appropriate
-- idx_user_id index already exists on urls.user_id — InnoDB will reuse it

ALTER TABLE inest_stg_db.urls
    ADD CONSTRAINT fk_urls_user_id
        FOREIGN KEY (user_id)
        REFERENCES tiny_users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE;
