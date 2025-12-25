-- schema.sql

-- Drop tables if they exist to ensure a clean slate on re-creation.
-- This is useful for development but should be used with caution in production.
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS users;

-- Users Table: Stores information for both lecturers and students.
-- The 'role' column differentiates between the two user types.
CREATE TABLE users (
    user_id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    id_number VARCHAR(50) UNIQUE,
    role VARCHAR(10) NOT NULL CHECK (role IN ('lecturer', 'student', 'admin')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- Subjects Table: Stores subjects created by lecturers.
-- Each subject is linked to a lecturer via the 'lecturer_id'.
CREATE TABLE subjects (
    subject_id SERIAL PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL,
    subject_code VARCHAR(20) UNIQUE NOT NULL,
    lecturer_id INT NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lecturer
        FOREIGN KEY(lecturer_id) 
        REFERENCES users(user_id)
        ON DELETE CASCADE -- If a lecturer account is deleted, their subjects are also deleted.
);

-- Enrollments Table: A linking table that maps which students are enrolled in which subjects.
-- This handles the many-to-many relationship between students and subjects.
CREATE TABLE enrollments (
    enrollment_id SERIAL PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    enrollment_date TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_student
        FOREIGN KEY(student_id) 
        REFERENCES users(user_id)
        ON DELETE CASCADE, -- If a student account is deleted, their enrollments are removed.
    CONSTRAINT fk_subject
        FOREIGN KEY(subject_id) 
        REFERENCES subjects(subject_id)
        ON DELETE CASCADE, -- If a subject is deleted, enrollments are removed.
    UNIQUE (student_id, subject_id) -- Ensures a student cannot be enrolled in the same subject more than once.
);

-- Attendance Table: Records the attendance status for a student in a specific subject on a given date.
CREATE TABLE attendance (
    attendance_id SERIAL PRIMARY KEY,
    subject_id INT NOT NULL,
    student_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status VARCHAR(10) NOT NULL CHECK (status IN ('Present', 'Absent', 'Late')),
    recorded_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_subject_attendance
        FOREIGN KEY(subject_id) 
        REFERENCES subjects(subject_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_student_attendance
        FOREIGN KEY(student_id) 
        REFERENCES users(user_id)
        ON DELETE CASCADE,
    UNIQUE (subject_id, student_id, attendance_date) -- Prevents duplicate attendance records for the same student, subject, and day.
);

-- Add some comments for academic purposes
COMMENT ON COLUMN users.role IS 'User role determines permissions: ''lecturer'' or ''student''';
COMMENT ON CONSTRAINT fk_lecturer ON subjects IS 'Links a subject to the lecturer who teaches it.';
COMMENT ON TABLE enrollments IS 'Resolves the many-to-many relationship between students and subjects.';
-- A bug in the previous SQL, correcting the unique constraint name for the comment
-- COMMENT ON CONSTRAINT uq_student_subject ON enrollments IS 'Prevents a student from enrolling in the same course multiple times.';
COMMENT ON TABLE attendance IS 'Stores attendance records.';
-- A bug in the previous SQL, correcting the unique constraint name for the comment
-- COMMENT ON CONSTRAINT uq_attendance_record ON attendance IS 'Ensures attendance is marked only once per student per subject per day.';

-- Corrected comments without specifying constraint names that are auto-generated
COMMENT ON COLUMN enrollments.student_id IS 'Part of the composite key to prevent duplicate enrollments.';
COMMENT ON COLUMN attendance.attendance_date IS 'Part of the composite key to prevent duplicate attendance marking.';
