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

-- Create the restricted application account separately, replacing WEB_PRIVATE_IP
-- and the password with values for your own environment:
--
-- CREATE USER 'student_reader'@'WEB_PRIVATE_IP'
-- IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_STRONG_PASSWORD';
--
-- GRANT SELECT ON university.student
-- TO 'student_reader'@'WEB_PRIVATE_IP';
--
-- SHOW GRANTS FOR 'student_reader'@'WEB_PRIVATE_IP';
