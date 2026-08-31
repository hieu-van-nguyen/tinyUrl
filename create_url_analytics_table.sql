-- Analytics / Clicks Table
CREATE TABLE IF NOT EXISTS inest_stg_db.url_analytics (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    url_id BIGINT UNSIGNED NOT NULL,
    clicked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    referrer TEXT DEFAULT NULL,

    INDEX idx_url_id (url_id),
    INDEX idx_clicked_at (clicked_at),
    CONSTRAINT fk_analytics_urls FOREIGN KEY (url_id)
    REFERENCES urls (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;