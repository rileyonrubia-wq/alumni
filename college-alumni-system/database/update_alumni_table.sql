-- Add new fields for enhanced alumni directory features
SET @dbname = DATABASE();

-- Add expertise column if it doesn't exist
SET @exist_expertise = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @dbname
    AND TABLE_NAME = 'alumni'
    AND COLUMN_NAME = 'expertise'
);

SET @sql_expertise = IF(@exist_expertise = 0,
    'ALTER TABLE alumni ADD COLUMN expertise TEXT NULL AFTER company',
    'SELECT "expertise column already exists" AS message'
);
PREPARE stmt FROM @sql_expertise;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add is_mentor column if it doesn't exist
SET @exist_mentor = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @dbname
    AND TABLE_NAME = 'alumni'
    AND COLUMN_NAME = 'is_mentor'
);

SET @sql_mentor = IF(@exist_mentor = 0,
    'ALTER TABLE alumni ADD COLUMN is_mentor BOOLEAN DEFAULT FALSE AFTER expertise',
    'SELECT "is_mentor column already exists" AS message'
);
PREPARE stmt FROM @sql_mentor;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add job_referral column if it doesn't exist
SET @exist_referral = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @dbname
    AND TABLE_NAME = 'alumni'
    AND COLUMN_NAME = 'job_referral'
);

SET @sql_referral = IF(@exist_referral = 0,
    'ALTER TABLE alumni ADD COLUMN job_referral BOOLEAN DEFAULT FALSE AFTER is_mentor',
    'SELECT "job_referral column already exists" AS message'
);
PREPARE stmt FROM @sql_referral;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Initialize any NULL values in the new columns with defaults
UPDATE alumni SET 
    expertise = COALESCE(expertise, ''),
    is_mentor = COALESCE(is_mentor, FALSE),
    job_referral = COALESCE(job_referral, FALSE);