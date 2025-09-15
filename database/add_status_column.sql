-- Add status column to existing users table
-- Run this SQL command in your database to add the missing status column

ALTER TABLE users ADD COLUMN status ENUM('active', 'suspended', 'pending') DEFAULT 'active' AFTER role;

-- Update existing users to have 'active' status
UPDATE users SET status = 'active' WHERE status IS NULL;
