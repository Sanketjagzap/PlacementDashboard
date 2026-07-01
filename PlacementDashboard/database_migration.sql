-- Migration script to add diploma marks field to existing database
-- Run this if you already have the database set up and want to add the new field

-- Add diploma marks column to students table
ALTER TABLE students ADD COLUMN marks_diploma FLOAT CHECK (marks_diploma >= 0 AND marks_diploma <= 100) AFTER marks_12th;

-- Update sample student to have diploma marks (for DSY student)
UPDATE students SET year = 'DSY', marks_12th = NULL, marks_diploma = 87.2 WHERE prn = 'PRN008';