-- Member 4: handy administrator queries (run in phpMyAdmin / MySQL).
USE salary_calculator;

-- View all registered users
SELECT * FROM Users;

-- Search users by name
SELECT * FROM Users WHERE name LIKE '%Shova%';

-- Count total users
SELECT COUNT(*) AS total_users FROM Users;

-- View administrators
SELECT * FROM Users WHERE role = 'admin';

-- Update user information
UPDATE Users SET name = 'Updated Name' WHERE user_id = 1;

-- Change user role
UPDATE Users SET role = 'admin' WHERE user_id = 1;

-- Deactivate user account
UPDATE Users SET is_active = 0 WHERE user_id = 1;
