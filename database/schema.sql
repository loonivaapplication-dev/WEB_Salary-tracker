-- Salary Tracker - complete database schema (replaces admin.sql, users.sql,
-- database.sql and salarycalculator.sql).
-- Import once:  mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS salary_calculator CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE salary_calculator;

-- Member 1 / Member 4: accounts and administrator management
CREATE TABLE IF NOT EXISTS Users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Member 2: one saved hourly wage per student
CREATE TABLE IF NOT EXISTS Wage_Settings (
    wage_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL UNIQUE,
    hourly_rate DECIMAL(8,2) NOT NULL CHECK (hourly_rate > 0),
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Members 2 and 3: working hours. hourly_wage is the rate that applied when the
-- shift was saved, so earnings = total_hours * hourly_wage (this replaces the
-- old Salary_Records table, which duplicated the same data).
CREATE TABLE IF NOT EXISTS Work_Records (
    work_id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    work_date     DATE NOT NULL,
    start_time    TIME NOT NULL,
    end_time      TIME NOT NULL,
    break_minutes INT NOT NULL DEFAULT 0 CHECK (break_minutes >= 0),
    total_hours   DECIMAL(5,2) NOT NULL,
    hourly_wage   DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_work_user_date (user_id, work_date),
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- To create the first administrator: register normally on the website, then run
--   UPDATE Users SET role = 'admin' WHERE email = 'your-email@example.com';
