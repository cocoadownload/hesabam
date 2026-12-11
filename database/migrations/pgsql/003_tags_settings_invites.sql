ALTER TABLE users ADD COLUMN IF NOT EXISTS default_currency VARCHAR(30) NOT NULL DEFAULT 'تومان';
ALTER TABLE users ADD COLUMN IF NOT EXISTS default_calendar VARCHAR(20) NOT NULL DEFAULT 'jalali';
ALTER TABLE users ADD COLUMN IF NOT EXISTS number_digits VARCHAR(16) NOT NULL DEFAULT 'persian';

CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO system_settings (setting_key, setting_value) VALUES
    ('registration_mode', 'open'),
    ('default_currency', 'تومان'),
    ('default_calendar', 'jalali'),
    ('number_digits', 'persian')
ON CONFLICT (setting_key) DO NOTHING;

CREATE TABLE IF NOT EXISTS registration_invites (
    id BIGSERIAL PRIMARY KEY,
    identifier VARCHAR(160) NOT NULL UNIQUE,
    note VARCHAR(160) NULL,
    created_by BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    used_by_user_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS company_tags (
    id BIGSERIAL PRIMARY KEY,
    company_id BIGINT NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    tag_name VARCHAR(60) NOT NULL,
    CONSTRAINT uq_company_tag UNIQUE (company_id, tag_name)
);

CREATE INDEX IF NOT EXISTS idx_company_tags_name ON company_tags(tag_name);

INSERT INTO company_tags (company_id, tag_name)
SELECT id, COALESCE(NULLIF(TRIM(group_type), ''), 'دُنگی')
FROM companies
ON CONFLICT (company_id, tag_name) DO NOTHING;
