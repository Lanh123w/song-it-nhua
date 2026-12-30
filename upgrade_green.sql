CREATE TABLE IF NOT EXISTS green_schedules (
    account_id INT UNSIGNED PRIMARY KEY,
    campus VARCHAR(32) NOT NULL,
    ward VARCHAR(80) NOT NULL,
    email VARCHAR(254) NOT NULL,
    shifts TEXT NOT NULL,
    consent_at DATETIME NOT NULL,
    last_sent DATE NULL
);

CREATE TABLE IF NOT EXISTS green_checkins (
    account_id INT UNSIGNED NOT NULL,
    study_day DATE NOT NULL,
    brought_cup TINYINT NOT NULL,
    PRIMARY KEY (account_id, study_day)
);