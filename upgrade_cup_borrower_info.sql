USE song_it_nhua;

ALTER TABLE eco_loans
    ADD COLUMN IF NOT EXISTS borrower_name VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS student_id VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS borrower_phone CHAR(10) NULL;
