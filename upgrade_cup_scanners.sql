CREATE TABLE IF NOT EXISTS cup_scanners (
    owner_hash CHAR(64) PRIMARY KEY,
    `channel` CHAR(32) NOT NULL UNIQUE,
    secret_hash CHAR(64) NOT NULL,
    paired TINYINT NOT NULL DEFAULT 0,
    expires BIGINT NOT NULL,
    scan_code CHAR(12) NULL,
    `revision` BIGINT NOT NULL DEFAULT 0
);
