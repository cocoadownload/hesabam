ALTER TABLE users
    ADD COLUMN default_currency VARCHAR(30) NOT NULL DEFAULT 'تومان',
    ADD COLUMN default_calendar VARCHAR(20) NOT NULL DEFAULT 'jalali',
    ADD COLUMN number_digits VARCHAR(16) NOT NULL DEFAULT 'persian';

CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
    ('registration_mode', 'open'),
    ('default_currency', 'تومان'),
    ('default_calendar', 'jalali'),
    ('number_digits', 'persian');

CREATE TABLE IF NOT EXISTS registration_invites (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(160) NOT NULL UNIQUE,
    note VARCHAR(160) NULL,
    created_by BIGINT UNSIGNED NULL,
    used_by_user_id BIGINT UNSIGNED NULL,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ri_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_ri_used_user FOREIGN KEY (used_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS company_tags (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    tag_name VARCHAR(60) NOT NULL,
    UNIQUE KEY uq_company_tag (company_id, tag_name),
    INDEX idx_company_tags_name (tag_name),
    CONSTRAINT fk_ct_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO company_tags (company_id, tag_name)
SELECT id, COALESCE(NULLIF(TRIM(group_type), ''), 'دُنگی')
FROM companies;
