-- Add approval field to jobs table
ALTER TABLE jobs
ADD COLUMN is_approved BOOLEAN DEFAULT FALSE AFTER is_active,
ADD INDEX idx_approval (is_approved, is_active);

-- Update existing jobs to be approved
UPDATE jobs SET is_approved = TRUE WHERE is_active = TRUE;