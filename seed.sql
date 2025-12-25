-- seed.sql: Sample users for initial setup
--
-- INSTRUCTIONS:
-- 1. Run the `create_hash.php` script (php create_hash.php) to generate a password hash for 'pass123'.
-- 2. Copy the generated hash.
-- 3. Replace the placeholder hash below ('$2y$10$...') with the hash you copied.
-- 4. Run this SQL file against your database using psql.

-- Lecturer User
-- The default password is 'pass123'
INSERT INTO users (username, password_hash, full_name, role) 
VALUES ('lecturer1', '$2y$10$VFLi/e/RAxT9M95ALFob/.8nK51g2r3Q0n5u3ENW3sYvx8j2sT7aG', 'Dr. Alan Turing', 'lecturer');

-- Student User
-- The default password is 'pass123'
INSERT INTO users (username, password_hash, full_name, role) 
VALUES ('student1', '$2y$10$VFLi/e/RAxT9M95ALFob/.8nK51g2r3Q0n5u3ENW3sYvx8j2sT7aG', 'Ada Lovelace', 'student');

-- You can add more users here if needed.
-- Example of a second student:
-- INSERT INTO users (username, password_hash, full_name, role)
-- VALUES ('student2', '$2y$10$VFLi/e/RAxT9M95ALFob/.8nK51g2r3Q0n5u3ENW3sYvx8j2sT7aG', 'Grace Hopper', 'student');
