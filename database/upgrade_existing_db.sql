-- Only needed if you already imported the OLD separate SQL files.
-- Brings an existing salary_calculator database up to the merged schema.
-- (A brand-new database should use schema.sql instead.)
-- Run each statement once; skip any that report the column/index already exists.

USE salary_calculator;

ALTER TABLE Users
    ADD COLUMN role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Keep only each student's newest saved wage, then allow one row per student
DELETE w1 FROM Wage_Settings w1
JOIN Wage_Settings w2 ON w1.user_id = w2.user_id AND w1.wage_id < w2.wage_id;
ALTER TABLE Wage_Settings ADD UNIQUE KEY uq_wage_user (user_id);

ALTER TABLE Work_Records
    ADD COLUMN hourly_wage DECIMAL(10,2) NOT NULL DEFAULT 0,
    ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD INDEX idx_work_user_date (user_id, work_date);

-- Give existing shifts the student's saved wage
UPDATE Work_Records r
JOIN Wage_Settings w ON w.user_id = r.user_id
SET r.hourly_wage = w.hourly_rate
WHERE r.hourly_wage = 0;

-- Salary_Records is no longer used (earnings are calculated from Work_Records)
-- DROP TABLE IF EXISTS Salary_Records;
