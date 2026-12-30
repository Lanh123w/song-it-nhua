ALTER TABLE account
    MODIFY COLUMN role ENUM('admin','user','staff') NOT NULL DEFAULT 'user',
    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL;
