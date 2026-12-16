CREATE DATABASE IF NOT EXISTS university
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE university;

CREATE TABLE IF NOT EXISTS student (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    course VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_student_email (email)
);

INSERT INTO student (name, email, course)
VALUES
    ('Rahul Sharma', 'rahul@example.com', 'Computer Science'),
    ('Priya Patil', 'priya@example.com', 'Information Technology'),
    ('Amit Kumar', 'amit@example.com', 'Electronics')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    course = VALUES(course);

-- Create a dedicated application account on the DB server.
-- Replace WEB_PRIVATE_IP and use a unique strong password.
-- This account can view, add, and delete student rows, but cannot update
-- existing rows or modify the schema.
--
-- CREATE USER 'student_manager'@'WEB_PRIVATE_IP'
-- IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_STRONG_PASSWORD';
--
-- GRANT SELECT, INSERT, DELETE ON university.student
-- TO 'student_manager'@'WEB_PRIVATE_IP';
--
-- SHOW GRANTS FOR 'student_manager'@'WEB_PRIVATE_IP';
--
-- If the old read-only account is no longer needed by the application,
-- keep it for separate read-only tests or remove it deliberately:
-- DROP USER 'student_reader'@'WEB_PRIVATE_IP';
